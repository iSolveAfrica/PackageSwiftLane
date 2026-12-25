<style>
    * {
        margin: 0;
        padding: 0;
    }

    body {
        font: 14px/1.4 Helvetica, Arial, sans-serif;
    }

    #page-wrap {
        width: 800px;
        margin: 0 auto;
    }

    #header {
        height: 15px;
        width: 100%;
        margin: 20px 0;
        background: #222;
        text-align: center;
        color: white;
        font: bold 15px Helvetica, Sans-Serif;
        text-decoration: uppercase;
        letter-spacing: 20px;
        padding: 8px 0px;
    }

    #address {
        width: 250px;
        height: 150px;
        float: left;
    }

    #customer {
        overflow: hidden;
    }

    #logo {
        text-align: right;
        float: right;
        position: relative;
        margin-top: 25px;
        border: 1px solid #fff;
        max-width: 540px;
        overflow: hidden;
    }

    #customer-title {
        font-size: 20px;
        font-weight: bold;
        float: left;
    }

    #meta {
        margin-top: 1px;
        width: 100%;
        float: right;
    }

    #meta td {
        text-align: right;
    }

    #meta td.meta-head {
        text-align: left;
        background: #6c757d;
        color: white;
    }

    #meta td textarea {
        width: 100%;
        height: 20px;
        text-align: right;
    }

    #signing {
        margin-top: 0px;
        width: 100%;
        text-align: center;
    }

    #signing td {
        text-align: center;
    }

    #signing td.signing-head {
        text-align: center;
        background: #eee;
    }

    #signing td textarea {
        width: 100%;
        height: 20px;
        text-align: center;
    }

    #items {
        clear: both;
        width: 100%;
        margin: 30px 0 0 0;
        border: 1px solid black;
        border-collapse: collapse;
    }

    #items th {
        background: #6c757d;
        color: white;
        padding: 2px;
        border: 1px solid black;
    }

    #items td {
        border: 1px solid black;
        padding: 3px;
        text-align: center;
    }

    #items textarea {
        width: 80px;
        height: 50px;
    }

    #items tr.item-row td {
        vertical-align: top;
    }

    #items td.description {
        width: 300px;
    }

    #items td.item-name {
        width: 175px;
    }

    #items td.description textarea,
    #items td.item-name textarea {
        width: 100%;
    }

    #items td.total-line {
        border-right: 0;
        text-align: right;
    }

    #items td.total-value {
        border-left: 0;
        padding: 10px;
    }

    #items td.total-value textarea {
        height: 20px;
        background: none;
    }

    #items td.balance {
        background: #6c757d;
    }

    #items td.blank {
        border: 0;
    }

    #terms {
        text-align: center;
        margin: 20px 0 0 0;
    }

    #terms h5 {
        text-transform: uppercase;
        font: 13px Helvetica, Sans-Serif;
        letter-spacing: 10px;
        border-bottom: 1px solid black;
        padding: 0 0 8px 0;
        margin: 0 0 8px 0;
    }

    #terms textarea {
        width: 100%;
        text-align: center;
    }

    .delete-wpr {
        position: relative;
    }

    .delete {
        display: block;
        color: #000;
        text-decoration: none;
        position: absolute;
        background: #EEEEEE;
        font-weight: bold;
        padding: 0px 3px;
        border: 1px solid;
        top: -6px;
        left: -22px;
        font-family: Verdana;
        font-size: 12px;
    }
</style>


<page backtop="15mm" backbottom="15mm" backleft="15mm" backright="15mm" style="font-size: 13px; font-family: helvetica">


    <table style="width: 100%;">
        <tr>
            <td style="width: 20%">
                <?php $logo = dirname(__DIR__, 3) . '/assets/' . ($core->logo ?? ''); ?>
                <?php if (!empty($core->logo) && is_file($logo)): ?>
                <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') ?>" width="<?= (int) $core->thumb_w ?>" height="<?= (int) $core->thumb_h ?>" />
                <?php else: ?>
                <?= htmlspecialchars((string) $core->site_name, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </td>
            <td style="width: 40%; text-align: center">
                <?php echo $lang['inv-shipping1'] ?>: <?php echo $core->c_nit; ?> <br>
                <?php echo $lang['inv-shipping2'] ?>: <?php echo $core->c_phone; ?><br>
                <?php echo $lang['inv-shipping3'] ?>: <?php echo $core->site_email; ?><br>
                <?php echo $lang['inv-shipping4'] ?>: <?php echo $core->c_address; ?> - <?php echo $core->c_country; ?>-<?php echo $core->c_city; ?>
            </td>
            <td style="width: 40%; text-align: center">
                <br><barcode type="C128" value="<?= htmlspecialchars((string) ($row->order_prefix . $row->order_no), ENT_QUOTES, 'UTF-8') ?>" style="width: 50mm; height: 12mm" />
            </td>

        </tr> 
    </table>
    <hr style=" height: 1px; color: solid grey;">
    <br>

    <table id="meta" style="width: 100%;  border-collapse: collapse;">
        <tr style="border: 1px solid black">
            <td rowspan="5" style="border: 1px solid white;  text-align: left; width: 60%">
                <strong style="font-size: 15px"><?php echo $lang['inv-shipping5'] ?></strong> <br>
                <?php echo $sender_data->fname . " " . $sender_data->lname; ?><br> <br>
                <?php echo $address_order->sender_address; ?> <br>
                <?php echo $address_order->sender_country . " | " . $address_order->sender_city; ?> <br>
                <?php echo $sender_data->phone; ?> <br>
                <?php echo $sender_data->email; ?>
            </td>
            <td style="border-bottom:  2px; border-top:  2px; border-left: 2px" class="meta-head">
                <p style="color:white;"><?php echo $lang['inv-shipping6'] ?></p>
            </td>
            <td style="border: 2px">
                <?php echo isset($met_payment->name_pay) ? $met_payment->name_pay : ''; ?>
            </td>
        </tr>
        <tr>
            <td style="border-bottom:  2px" class="meta-head">
                <p style="color:white;"><?php echo $lang['inv-shipping7'] ?></p>
            </td>
            <td style="border: 2px"><?php echo $courier_com->name_com; ?></td>
        </tr>
        <tr>
            <td style="border-bottom:  2px" class="meta-head">
                <p style="color:white;"><?php echo $lang['inv-shipping8'] ?></p>
            </td>
            <td style="border: 2px"><?php echo $fecha; ?></td>
        </tr>
        <tr>
            <td style="border-bottom:  2px;" class="meta-head">
                <p style="color:white;"><?php echo $lang['inv-shipping9'] ?>.</p>
            </td>
            <td style="border: 2px"><b><?php echo $row->order_prefix . $row->order_no; ?></b></td>
        </tr>
    </table>


    <table id="items" style="width: 100%; border-collapse: collapse; margin-right:  5px">
        <tr style=" border: 1px solid black; padding: 2px;">
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="5%"><b><?php echo $lang['left214'] ?></b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="31%"><b><?php echo $lang['left213'] ?></b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="12%"><b><?php echo $lang['left215'] ?></b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="12%"><b><?php echo $lang['left216'] ?></b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="12%"><b><?php echo $lang['left217'] ?></b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="12%"><b><?php echo $lang['left218'] ?></b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="12%"><b>Weight vol</b></th>
            <th style="color:white; border: 1px solid black; padding: 2px;" width="12%"><b>Fixed charge</b></th>
            <th style="color:white;  border: 1px solid black; padding: 2px;" width="12%"><b>Declared value</b></th>
        </tr>

        <?php

                    $sumador_total = 0;
            $sumador_libras = 0;
            $sumador_volumetric = 0;
            $sumador_valor_declarado = 0;
            $max_fixed_charge = 0;
            $sumador_fixed_charge = 0;
            $precio_total = 0;
            $total_impuesto = 0;
            $total_seguro = 0;
            $total_peso = 0;
            $total_descuento = 0;
            $total_impuesto_aduanero = 0;
            $total_valor_declarado = 0;
            $weight_item = 0;
            $total_metric = 0;
            
            foreach ($order_items as $row_item) {

                $description_item = $row_item->order_item_description;
                $weight_item =  (float) $row_item->order_item_weight;
                $length_item =  (float) $row_item->order_item_length;
                $width_item =  (float) $row_item->order_item_width;
                $height_item =  (float) $row_item->order_item_height;
                $meter = (float) $row->volumetric_percentage ?: (float) ($core->meter ?? 0) ?: 1; // older rows have no divisor: use the one in Settings


                $total_metric =  ($length_item *  $width_item *  $height_item) /  $meter;
                $total_metric = round($total_metric, 2);

                $sumador_libras += $weight_item; //Sumador
                $sumador_volumetric += $total_metric; //Sumador
                // calculate weight x price
                if ($sumador_libras > $sumador_volumetric) {
                    $calculate_weight = $sumador_libras;
                } else {
                    $calculate_weight = $sumador_volumetric;
                }

                $sumador_total =  ($calculate_weight *  (float)$row->value_weight);

               $sumador_valor_declarado += (float)$row_item->order_item_declared_value;
                $sumador_fixed_charge += (float)$row_item->order_item_fixed_value;
                $max_fixed_charge += (float)$row_item->order_item_fixed_value;

                if ($sumador_total > $core->min_cost_tax) {
                    $total_impuesto = $sumador_total * $row->tax_value / 100;
                }

                if ($sumador_valor_declarado > $core->min_cost_declared_tax) {
                    $total_valor_declarado = $sumador_valor_declarado * $row->declared_value / 100;
                }





            $total_descuento = $sumador_total * $row->tax_discount / 100;
            $total_peso = $sumador_libras + $sumador_volumetric; // Aquí se debería usar el peso acumulado

            $total_seguro = $row->tax_insurance_value * $row->total_insured_value / 100;

            $total_impuesto_aduanero = ($total_peso * $row->tax_custom_tariffis_value) / 100;

            $total_envio = ($sumador_total - $total_descuento) + $total_impuesto + $total_seguro + $total_impuesto_aduanero + $max_fixed_charge + $total_valor_declarado + $row->total_reexp;
            
            // Formatear valores para salida
            $sumador_total = number_format($sumador_total, 2, '.', '');
            $sumador_libras = number_format($sumador_libras, 2, '.', '');
            $sumador_volumetric = number_format($sumador_volumetric, 2, '.', '');
            $total_envio = number_format($total_envio, 2, '.', '');
            $total_seguro = number_format($total_seguro, 2, '.', '');
            $total_peso = number_format($total_peso, 2, '.', '');
            $total_impuesto_aduanero = number_format($total_impuesto_aduanero, 2, '.', '');
            $total_impuesto = number_format($total_impuesto, 2, '.', '');
            $sumador_valor_declarado = number_format($sumador_valor_declarado, 2, '.', '');
            $total_valor_declarado = number_format($total_valor_declarado, 2, '.', '');

        ?>

            <tr class="item-row">
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $row_item->order_item_quantity; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $description_item; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $weight_item; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $row_item->order_item_length; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $row_item->order_item_width; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $row_item->order_item_height; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $total_metric; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $row_item->order_item_fixed_value; ?></td>
                <td style=" border: 1px solid black; padding: 3px;"><?php echo $row_item->order_item_declared_value; ?></td>

            </tr>
        <?php

        } ?>

        <tr class="">
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b><?php echo $lang['left240'] ?></b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center"><?php echo $sumador_total; ?></td>

        </tr>

        <tr class="">
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"><b>Price &nbsp; <?php echo $core->weight_p; ?>:</b> <?php echo $row->value_weight; ?></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b>Discount <?php echo (float) $row->tax_discount; ?> % </b>
            </td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center"><?php echo $total_descuento; ?></td>

        </tr>

        <tr>
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"><b><?php echo $lang['left232'] ?>:</b> <span id="total_libras"><?php echo $sumador_libras; ?></span></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b>Shipping insurance <?php echo (float) $row->tax_insurance_value; ?> % </b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center" id="insurance"><?php echo $total_seguro; ?></td>

        </tr>

        <tr>
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"><b><?php echo $lang['left234'] ?>:</b> <span id="total_volumetrico"><?php echo $sumador_volumetric; ?></span></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"> <b>Customs tariffs <?php echo (float) $row->tax_custom_tariffis_value; ?> %</b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center" id="total_impuesto_aduanero"><?php echo $total_impuesto_aduanero; ?></td>


        </tr>

        <tr>
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"><b><?php echo $lang['left236'] ?></b>: <span id="total_peso"><?php echo $total_peso; ?></span></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b>Tax <?php echo (float) $row->tax_value; ?> % </b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center" id="impuesto"><?php echo $total_impuesto; ?></td>

        </tr>

        <tr>
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"><b>Total declared value:</b> <span id="total_peso"><?php echo $sumador_valor_declarado; ?></span></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b>Declared tax <?php echo (float) $row->declared_value; ?> %</b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center" id="impuesto"><?php echo $total_valor_declarado; ?></td>

        </tr>

        <tr>
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b>Re expedition</b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center" id="impuesto"><?php echo (float) $row->total_reexp; ?></td>

        </tr>


        <tr>
            <td style=" border: 1px solid black; padding: 3px;" colspan="2"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;"></td>
            <td style=" border: 1px solid black; padding: 3px;" colspan="3" class="text-right"><b><?php echo $lang['add-title44'] ?> &nbsp; <?php echo $core->currency; ?></b></td>
            <td style=" border: 1px solid black; padding: 3px;" class="text-center" id="total_envio"><?php echo $total_envio; ?></td>


        </tr>
    </table>
    <br>
    <table style="width: 100%;">
        <tr>
            <td style="width: 20%">
            </td>
            <td style="width: 60%; text-align: center">
                <h5><?php echo $lang['inv-shipping18'] ?></h5>

            </td>
            <td style="width: 20%; text-align: center">

            </td>

        </tr>
    </table>
    <hr style=" height: 1px; color: solid grey;">
    <p align="justify"><?php echo cdp_cleanOut($core->interms); ?></p>

    <table cellspacing="10" style="width: 100%; text-align: left; font-size: 11pt;">
        <tr>
            <td style="width:30%;text-align: center;border-top:solid 0px"></td>
            <td style="width:10%;text-align: center;border-top:solid 0px"></td>
            <td style="width:60%;text-align: center;border-top:solid 0px; ">

            </td>
        </tr>
        <tr>
            <td style="width:40%;text-align: center;">
                <hr style=" height: 1px; color: solid grey; margin-top:45px">

                <br>

                <?php echo $core->signing_company; ?>

            </td>
            <td style="width:60%;text-align: center">


                <hr style=" height: 1px; color: solid grey; margin-top: 45px">

                <br>

                <?php echo $core->signing_customer; ?>
            </td>
        </tr>
    </table>

</page>