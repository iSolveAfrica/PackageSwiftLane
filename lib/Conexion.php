<?php

// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
// *                                                                       *
// * This software and its source code are proprietary and confidential    *
// * property of iSolveAfrica Ltd. and were developed specifically for     *
// * Swiftlane.                                                            *
// *                                                                       *
// * The software may not be copied, reproduced, modified, distributed,    *
// * sublicensed, published, or used in whole or in part except as         *
// * expressly permitted under the applicable license or written           *
// * agreement with iSolveAfrica Ltd. Any permitted copies or derivative   *
// * works must retain this copyright notice and all applicable            *
// * proprietary notices.                                                  *
// *                                                                       *
// *************************************************************************


// Recycle bin: who is acting (MySQL session variables read by the capture
// triggers) and the copy-before-delete fallback (helpers/recycle_bin.php).
require_once __DIR__ . '/../helpers/recycle_bin.php';

class Conexion
{
    private $db_host = CDP_DB_HOST;
    private $db_name = CDP_DB_NAME;
    private $db_user = CDP_DB_USER;
    private $db_pass = CDP_DB_PASS;
    public $dbh;
    private $stmt;
    private $error;
    // Has the current statement been executed and its rows not yet fetched?
    // The codebase's usual pattern is cdp_query(); cdp_execute(); cdp_registros();
    // and the fetch methods execute too, so without this flag every read query
    // reached MySQL twice (130 -> 65 queries on the dashboard alone).
    private $executed = false;
    // One PDO handle per request. `new Conexion` is written per query all over
    // the app; each one used to open (or re-take) the persistent connection and
    // send SET NAMES again.
    private static $sharedDbh = null;
    // The SQL and values of the current statement, kept so a DELETE can be
    // copied to the recycle bin with exactly the same WHERE before it runs.
    private $sql = '';
    private $binds = [];

    public function __construct()
    {
        if (self::$sharedDbh instanceof PDO) {
            $this->dbh = self::$sharedDbh;
            return;
        }
        // CDP_DB_HOST may carry a port ("db.example.com:3307"); CDP_DB_PORT is also honoured.
        $host = $this->db_host;
        $port = defined('CDP_DB_PORT') ? (int) CDP_DB_PORT : 0;
        if (strpos($host, ':') !== false && strpos($host, '/') === false) {
            [$host, $p] = explode(':', $host, 2);
            $port = (int) $p;
        }
        $dsn = 'mysql:host=' . $host . ($port > 0 ? ';port=' . $port : '') . ';dbname=' . $this->db_name . ';charset=utf8mb4';
        $options = array(
            PDO::ATTR_PERSISTENT => true,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT
        );

        // Instanciar PDO
        try {
            $this->dbh = new PDO($dsn, $this->db_user, $this->db_pass, $options);
            // utf8mb4 so 4-byte characters (emoji in WhatsApp templates) round-trip intact.
            $this->dbh->exec('SET NAMES utf8mb4');
            self::$sharedDbh = $this->dbh;
            if (function_exists('rb_sessionContext')) {
                rb_sessionContext($this->dbh, true);
            }
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            // Log the details; never print them (they can include the host, user and DSN).
            error_log('DB connection failed: ' . $this->error);
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                http_response_code(503);
            }
            echo 'The service is temporarily unavailable. Please try again in a moment.';
        }
    }

    // Prepara la consulta
    public function cdp_query($sql)
    {
        $this->stmt = $this->dbh->prepare($sql);
        $this->executed = false;
        $this->sql = (string) $sql;
        $this->binds = [];
    }

    // Vincula un valor a un parámetro
    public function bind($param, $value, $type = null)
    {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
                    break;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
        $this->binds[] = [$param, $value, $type];
    }

    // Ejecuta la consulta
    public function cdp_execute()
    {
        // Nothing is deleted without a copy in the recycle bin. Tables with a
        // capture trigger copy themselves; for the rest the rows are copied
        // here first, and the DELETE is refused if that copy fails.
        // The copy and the DELETE commit together: a DELETE that fails leaves no
        // copy behind ($rbGuard, see rb_captureDelete).
        $rbGuard = null;
        if ($this->sql !== '' && function_exists('rb_isDelete') && rb_isDelete($this->sql)) {
            rb_sessionContext($this->dbh, false);
            if (!rb_captureDelete($this->dbh, $this->sql, $this->binds, $rbGuard)) {
                return false;
            }
        }
        try {
            $ok = $this->stmt->execute();
            $this->executed = (bool) $ok;
            if ($rbGuard !== null) {
                rb_endGuard($this->dbh, $rbGuard, (bool) $ok);
            }
            return $ok;
        } catch (PDOException $e) {
            if ($rbGuard !== null) {
                rb_endGuard($this->dbh, $rbGuard, false);
            }
            error_log('Database statement failed: ' . $e->getMessage());
            return false;
        }
    }

    // Execute only if the caller has not already done so. Fetching consumes
    // the result, so the flag is cleared: a second fetch call re-executes, as
    // it always did.
    private function cdp_executeOnce()
    {
        if (!$this->executed) {
            $this->cdp_execute();
        }
        $this->executed = false;
    }

    // Obtener el último error de la consulta
    public function cdp_error()
    {
        if ($this->stmt) {
            $error = $this->stmt->errorInfo();
            return isset($error[2]) ? $error[2] : '';
        }
        return '';
    }

    // Obtener los datos de la consulta
    public function cdp_registros()
    {
        $this->cdp_executeOnce();
        return $this->stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Obtener dato de la consulta
    public function cdp_registro()
    {
        $this->cdp_executeOnce();
        return $this->stmt->fetch(PDO::FETCH_OBJ);
    }

    // Obtener dato de la consulta
    public function cdp_fetch_assoc()
    {
        $this->cdp_executeOnce();
        return $this->stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Número de filas obtenidas
    public function cdp_rowCount()
    {
        return $this->stmt->rowCount();
    }

    public function cdp_fetch_all()
    {
        $this->cdp_executeOnce();
        return $this->stmt->fetchAll();
    }

    // Cierra la conexión
    public function cdp_cerrarConexion()
    {
        // Drops this instance's references only; the request-wide handle stays
        // open for the next `new Conexion`.
        $this->stmt = null;
        $this->dbh = null;
    }

    // Destructor para cerrar la conexión automáticamente
    public function __destruct()
    {
        $this->cdp_cerrarConexion();
    }
}

