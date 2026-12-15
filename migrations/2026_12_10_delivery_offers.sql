-- Delivery offers: a link sent to a customer whose parcels are ready but who has not asked for door delivery.
-- The link opens delivery_offer.php?t=<token> (no sign-in): choose a location, see the price, approve.
CREATE TABLE IF NOT EXISTS cdb_delivery_offers (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  token char(40) NOT NULL,
  customer_id int(11) NOT NULL,
  parcel_json text NOT NULL,
  channels varchar(60) NOT NULL DEFAULT '',
  sent_by int(11) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT current_timestamp(),
  expires_at datetime NOT NULL,
  opened_at datetime DEFAULT NULL,
  request_id bigint(20) unsigned DEFAULT NULL,
  declined_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY offer_token (token),
  KEY offer_customer (customer_id, created_at),
  KEY offer_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
