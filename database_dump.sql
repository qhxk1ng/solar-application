-- ============================================================
-- Database dump for: dbsolar
-- Host: 192.168.1.10
-- Reconstructed from application PHP source code
-- Engine: InnoDB, Charset: utf8mb4
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `dbsolar`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dbsolar`;

-- ============================================================
-- Table: dealer_data
-- Used by: register.php, create_dealer.php, update_dealer_data.php,
--          login_new.php, get_dealer_data.php, get_dealer_name.php,
--          get_dealer_code.php, verify_email.php
-- Primary key: dealer_code
-- ============================================================

DROP TABLE IF EXISTS `dealer_data`;
CREATE TABLE `dealer_data` (
  `dealer_code`        varchar(50)  NOT NULL,
  `phone`              varchar(20)  DEFAULT NULL,
  `name`               varchar(100) DEFAULT NULL,
  `password`           varchar(255) DEFAULT NULL,
  `email`              varchar(100) DEFAULT NULL,
  `is_verified`        tinyint(1)   NOT NULL DEFAULT 0,
  `verification_token` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`dealer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: users
-- Used by: register.php, upload_inverter_data.php, login_new.php,
--          verify_email.php, get_total_daily.php,
--          get_total_monthly.php, get_total_yearly.php
-- Primary key: id (auto-increment)
-- ============================================================

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`                 int          NOT NULL AUTO_INCREMENT,
  `username`           varchar(100) DEFAULT NULL,
  `password`           varchar(255) DEFAULT NULL,
  `email`              varchar(100) DEFAULT NULL,
  `role`               varchar(20)  NOT NULL DEFAULT 'customer',
  `dealer_id`          varchar(50)  DEFAULT NULL,
  `serial`             varchar(50)  DEFAULT NULL,
  `phone`              varchar(20)  DEFAULT NULL,
  `is_verified`        tinyint(1)   NOT NULL DEFAULT 0,
  `verification_token` varchar(255) DEFAULT NULL,
  `created_at`         timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: customer_data  (legacy / still active)
-- Used by: post_data.php, create_plant.php, checkdb.php,
--          update_echo_field.php, settings.php, login_new.php
-- Primary key: Serial
-- ============================================================

DROP TABLE IF EXISTS `customer_data`;
CREATE TABLE `customer_data` (
  `Serial`       varchar(50)    NOT NULL,
  `Customer`     varchar(100)   DEFAULT NULL,
  `Today`        decimal(10,3)  DEFAULT NULL,
  `Month`        decimal(10,3)  DEFAULT NULL,
  `Year`         decimal(10,3)  DEFAULT NULL,
  `Total`        decimal(10,3)  DEFAULT NULL,
  `Fault`        varchar(10)    DEFAULT NULL,
  `Va`           varchar(20)    DEFAULT NULL,
  `Ia`           varchar(20)    DEFAULT NULL,
  `Ip`           varchar(20)    DEFAULT NULL,
  `Vp`           varchar(20)    DEFAULT NULL,
  `f`            varchar(20)    DEFAULT NULL,
  `T`            varchar(20)    DEFAULT NULL,
  `P`            varchar(20)    DEFAULT NULL,
  `Time`         varchar(10)    DEFAULT NULL,
  `Date`         varchar(20)    DEFAULT NULL,
  `Packet`       varchar(50)    DEFAULT NULL,
  `model`        varchar(20)    DEFAULT NULL,
  `phase`        varchar(10)    DEFAULT NULL,
  `string`       varchar(10)    DEFAULT NULL,
  `ManfDate`     varchar(20)    DEFAULT NULL,
  `InstDate`     varchar(20)    DEFAULT NULL,
  `mainslowcut`  varchar(10)    DEFAULT NULL,
  `mainshighcut` varchar(10)    DEFAULT NULL,
  `fhighcut`     varchar(10)    DEFAULT NULL,
  `flowcut`      varchar(10)    DEFAULT NULL,
  `islanddelay`  varchar(10)    DEFAULT NULL,
  `restartdelay` varchar(10)    DEFAULT NULL,
  `Addrl1`       varchar(100)   DEFAULT NULL,
  `Addrl2`       varchar(100)   DEFAULT NULL,
  `City`         varchar(50)    DEFAULT NULL,
  `District`     varchar(50)    DEFAULT NULL,
  `State`        varchar(50)    DEFAULT NULL,
  `PIN`          varchar(10)    DEFAULT NULL,
  `Phone`        varchar(20)    DEFAULT NULL,
  `Email`        varchar(100)   DEFAULT NULL,
  `Appuser`      varchar(50)    DEFAULT NULL,
  `Apppass`      varchar(50)    DEFAULT NULL,
  `Protocol`     varchar(20)    DEFAULT NULL,
  `Host`         varchar(100)   DEFAULT NULL,
  `File`         varchar(100)   DEFAULT NULL,
  `echo`         text           DEFAULT NULL,
  `given_name`   varchar(100)   DEFAULT NULL,   -- Original installer-assigned device name. Never overwritten by customer renames.
  PRIMARY KEY (`Serial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_data  (legacy JSON blob store)
-- Used by: post_data.php
-- Primary key: serial
-- ============================================================

DROP TABLE IF EXISTS `inverter_data`;
CREATE TABLE `inverter_data` (
  `serial` varchar(50) NOT NULL,
  `data`   text        DEFAULT NULL,
  PRIMARY KEY (`serial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_data_now  (primary real-time data table)
-- Used by: upload_inverter_data.php, get_customer_data.php,
--          get_multiple_inverter_data.php, write_toinverter.php,
--          settings_all.php, manufacturer_inv_info.php,
--          get_all_customers.php
-- Primary key: serial
-- ============================================================

DROP TABLE IF EXISTS `inverter_data_now`;
CREATE TABLE `inverter_data_now` (
  `serial`      varchar(50)   NOT NULL,
  `customer`    varchar(100)  DEFAULT NULL,
  `model`       decimal(10,2) DEFAULT NULL,
  `power`       decimal(10,2) DEFAULT NULL,
  `today`       decimal(10,3) DEFAULT NULL,
  `month`       decimal(10,3) DEFAULT NULL,
  `year`        decimal(10,3) DEFAULT NULL,
  `total`       decimal(10,3) DEFAULT NULL,
  `fault`       varchar(10)   DEFAULT NULL,
  `time`        varchar(10)   DEFAULT NULL,
  `date`        varchar(20)   DEFAULT NULL,
  `phone`       varchar(20)   DEFAULT NULL,
  `password`    varchar(255)  DEFAULT NULL,
  `apppass`     varchar(50)   DEFAULT NULL,
  `email`       varchar(100)  DEFAULT NULL,
  `dealercode`  varchar(50)   DEFAULT NULL,
  `vgrid`       decimal(10,2) DEFAULT NULL,
  `igrid`       decimal(10,2) DEFAULT NULL,
  `vpanel`      decimal(10,2) DEFAULT NULL,
  `ipanel`      decimal(10,2) DEFAULT NULL,
  `freq`        decimal(10,2) DEFAULT NULL,
  `temp`        decimal(10,2) DEFAULT NULL,
  `toinverter`  text          DEFAULT NULL,
  `echo`        text          DEFAULT NULL,
  `last_update` timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`serial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_data_graph_day
-- Used by: upload_inverter_data.php, get_graph_data_day.php,
--          dashboard.php (via API)
-- Primary key: serial_yymmdd  (format: {serial}_{yymmdd})
-- Columns: val_HHMM — one per 5-minute interval (288 total)
-- ============================================================

DROP TABLE IF EXISTS `inverter_data_graph_day`;
CREATE TABLE `inverter_data_graph_day` (
  `serial_yymmdd` varchar(60)   NOT NULL,
  `val_0000` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0005` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0010` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0015` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0020` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0025` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0030` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0035` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0040` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0045` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0050` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0055` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0100` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0105` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0110` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0115` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0120` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0125` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0130` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0135` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0140` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0145` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0150` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0155` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0200` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0205` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0210` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0215` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0220` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0225` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0230` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0235` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0240` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0245` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0250` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0255` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0300` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0305` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0310` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0315` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0320` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0325` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0330` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0335` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0340` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0345` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0350` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0355` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0400` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0405` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0410` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0415` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0420` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0425` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0430` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0435` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0440` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0445` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0450` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0455` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0500` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0505` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0510` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0515` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0520` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0525` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0530` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0535` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0540` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0545` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0550` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0555` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0600` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0605` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0610` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0615` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0620` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0625` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0630` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0635` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0640` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0645` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0650` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0655` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0700` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0705` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0710` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0715` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0720` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0725` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0730` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0735` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0740` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0745` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0750` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0755` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0800` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0805` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0810` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0815` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0820` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0825` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0830` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0835` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0840` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0845` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0850` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0855` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0900` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0905` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0910` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0915` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0920` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0925` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0930` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0935` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0940` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0945` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0950` decimal(10,2) NOT NULL DEFAULT 0,
  `val_0955` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1000` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1005` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1010` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1015` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1020` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1025` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1030` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1035` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1040` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1045` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1050` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1055` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1100` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1105` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1110` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1115` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1120` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1125` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1130` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1135` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1140` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1145` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1150` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1155` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1200` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1205` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1210` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1215` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1220` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1225` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1230` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1235` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1240` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1245` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1250` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1255` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1300` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1305` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1310` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1315` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1320` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1325` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1330` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1335` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1340` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1345` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1350` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1355` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1400` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1405` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1410` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1415` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1420` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1425` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1430` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1435` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1440` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1445` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1450` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1455` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1500` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1505` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1510` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1515` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1520` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1525` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1530` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1535` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1540` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1545` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1550` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1555` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1600` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1605` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1610` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1615` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1620` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1625` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1630` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1635` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1640` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1645` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1650` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1655` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1700` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1705` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1710` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1715` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1720` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1725` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1730` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1735` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1740` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1745` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1750` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1755` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1800` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1805` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1810` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1815` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1820` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1825` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1830` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1835` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1840` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1845` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1850` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1855` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1900` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1905` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1910` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1915` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1920` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1925` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1930` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1935` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1940` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1945` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1950` decimal(10,2) NOT NULL DEFAULT 0,
  `val_1955` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2000` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2005` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2010` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2015` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2020` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2025` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2030` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2035` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2040` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2045` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2050` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2055` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2100` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2105` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2110` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2115` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2120` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2125` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2130` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2135` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2140` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2145` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2150` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2155` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2200` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2205` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2210` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2215` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2220` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2225` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2230` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2235` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2240` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2245` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2250` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2255` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2300` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2305` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2310` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2315` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2320` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2325` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2330` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2335` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2340` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2345` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2350` decimal(10,2) NOT NULL DEFAULT 0,
  `val_2355` decimal(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`serial_yymmdd`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_data_graph_month
-- Used by: upload_inverter_data.php, get_graph_data_month.php,
--          dashboard.php (via API)
-- Primary key: serial_yymm  (format: {serial}_{yymm})
-- Columns: day_01 to day_31 — one per calendar day
-- ============================================================

DROP TABLE IF EXISTS `inverter_data_graph_month`;
CREATE TABLE `inverter_data_graph_month` (
  `serial_yymm` varchar(60)   NOT NULL,
  `day_01`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_02`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_03`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_04`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_05`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_06`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_07`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_08`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_09`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_10`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_11`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_12`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_13`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_14`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_15`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_16`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_17`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_18`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_19`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_20`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_21`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_22`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_23`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_24`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_25`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_26`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_27`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_28`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_29`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_30`      decimal(10,3) NOT NULL DEFAULT 0,
  `day_31`      decimal(10,3) NOT NULL DEFAULT 0,
  PRIMARY KEY (`serial_yymm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_data_graph_year
-- Used by: upload_inverter_data.php, get_graph_data_year.php,
--          dashboard.php (via API)
-- Primary key: serial_yy  (format: {serial}_{yy})
-- Columns: month_01 to month_12
-- ============================================================

DROP TABLE IF EXISTS `inverter_data_graph_year`;
CREATE TABLE `inverter_data_graph_year` (
  `serial_yy`  varchar(60)   NOT NULL,
  `month_01`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_02`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_03`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_04`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_05`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_06`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_07`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_08`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_09`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_10`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_11`   decimal(10,3) NOT NULL DEFAULT 0,
  `month_12`   decimal(10,3) NOT NULL DEFAULT 0,
  PRIMARY KEY (`serial_yy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_data_graph_total
-- Used by: upload_inverter_data.php, get_graph_data_total.php,
--          dashboard.php (via API)
-- Primary key: serial
-- Columns: year_15 to year_75 — one per calendar year (2015–2075)
-- ============================================================

DROP TABLE IF EXISTS `inverter_data_graph_total`;
CREATE TABLE `inverter_data_graph_total` (
  `serial`  varchar(50)   NOT NULL,
  `year_15` decimal(10,3) NOT NULL DEFAULT 0,
  `year_16` decimal(10,3) NOT NULL DEFAULT 0,
  `year_17` decimal(10,3) NOT NULL DEFAULT 0,
  `year_18` decimal(10,3) NOT NULL DEFAULT 0,
  `year_19` decimal(10,3) NOT NULL DEFAULT 0,
  `year_20` decimal(10,3) NOT NULL DEFAULT 0,
  `year_21` decimal(10,3) NOT NULL DEFAULT 0,
  `year_22` decimal(10,3) NOT NULL DEFAULT 0,
  `year_23` decimal(10,3) NOT NULL DEFAULT 0,
  `year_24` decimal(10,3) NOT NULL DEFAULT 0,
  `year_25` decimal(10,3) NOT NULL DEFAULT 0,
  `year_26` decimal(10,3) NOT NULL DEFAULT 0,
  `year_27` decimal(10,3) NOT NULL DEFAULT 0,
  `year_28` decimal(10,3) NOT NULL DEFAULT 0,
  `year_29` decimal(10,3) NOT NULL DEFAULT 0,
  `year_30` decimal(10,3) NOT NULL DEFAULT 0,
  `year_31` decimal(10,3) NOT NULL DEFAULT 0,
  `year_32` decimal(10,3) NOT NULL DEFAULT 0,
  `year_33` decimal(10,3) NOT NULL DEFAULT 0,
  `year_34` decimal(10,3) NOT NULL DEFAULT 0,
  `year_35` decimal(10,3) NOT NULL DEFAULT 0,
  `year_36` decimal(10,3) NOT NULL DEFAULT 0,
  `year_37` decimal(10,3) NOT NULL DEFAULT 0,
  `year_38` decimal(10,3) NOT NULL DEFAULT 0,
  `year_39` decimal(10,3) NOT NULL DEFAULT 0,
  `year_40` decimal(10,3) NOT NULL DEFAULT 0,
  `year_41` decimal(10,3) NOT NULL DEFAULT 0,
  `year_42` decimal(10,3) NOT NULL DEFAULT 0,
  `year_43` decimal(10,3) NOT NULL DEFAULT 0,
  `year_44` decimal(10,3) NOT NULL DEFAULT 0,
  `year_45` decimal(10,3) NOT NULL DEFAULT 0,
  `year_46` decimal(10,3) NOT NULL DEFAULT 0,
  `year_47` decimal(10,3) NOT NULL DEFAULT 0,
  `year_48` decimal(10,3) NOT NULL DEFAULT 0,
  `year_49` decimal(10,3) NOT NULL DEFAULT 0,
  `year_50` decimal(10,3) NOT NULL DEFAULT 0,
  `year_51` decimal(10,3) NOT NULL DEFAULT 0,
  `year_52` decimal(10,3) NOT NULL DEFAULT 0,
  `year_53` decimal(10,3) NOT NULL DEFAULT 0,
  `year_54` decimal(10,3) NOT NULL DEFAULT 0,
  `year_55` decimal(10,3) NOT NULL DEFAULT 0,
  `year_56` decimal(10,3) NOT NULL DEFAULT 0,
  `year_57` decimal(10,3) NOT NULL DEFAULT 0,
  `year_58` decimal(10,3) NOT NULL DEFAULT 0,
  `year_59` decimal(10,3) NOT NULL DEFAULT 0,
  `year_60` decimal(10,3) NOT NULL DEFAULT 0,
  `year_61` decimal(10,3) NOT NULL DEFAULT 0,
  `year_62` decimal(10,3) NOT NULL DEFAULT 0,
  `year_63` decimal(10,3) NOT NULL DEFAULT 0,
  `year_64` decimal(10,3) NOT NULL DEFAULT 0,
  `year_65` decimal(10,3) NOT NULL DEFAULT 0,
  `year_66` decimal(10,3) NOT NULL DEFAULT 0,
  `year_67` decimal(10,3) NOT NULL DEFAULT 0,
  `year_68` decimal(10,3) NOT NULL DEFAULT 0,
  `year_69` decimal(10,3) NOT NULL DEFAULT 0,
  `year_70` decimal(10,3) NOT NULL DEFAULT 0,
  `year_71` decimal(10,3) NOT NULL DEFAULT 0,
  `year_72` decimal(10,3) NOT NULL DEFAULT 0,
  `year_73` decimal(10,3) NOT NULL DEFAULT 0,
  `year_74` decimal(10,3) NOT NULL DEFAULT 0,
  `year_75` decimal(10,3) NOT NULL DEFAULT 0,
  PRIMARY KEY (`serial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Table: inverter_total_data  (legacy — used by post_data.php)
-- Primary key: id  (format: {serial})
-- Columns: p15 to p65 — one per year (2015–2065)
-- ============================================================

DROP TABLE IF EXISTS `inverter_total_data`;
CREATE TABLE `inverter_total_data` (
  `id`   varchar(50)   NOT NULL,
  `p15`  decimal(10,3) NOT NULL DEFAULT 0,
  `p16`  decimal(10,3) NOT NULL DEFAULT 0,
  `p17`  decimal(10,3) NOT NULL DEFAULT 0,
  `p18`  decimal(10,3) NOT NULL DEFAULT 0,
  `p19`  decimal(10,3) NOT NULL DEFAULT 0,
  `p20`  decimal(10,3) NOT NULL DEFAULT 0,
  `p21`  decimal(10,3) NOT NULL DEFAULT 0,
  `p22`  decimal(10,3) NOT NULL DEFAULT 0,
  `p23`  decimal(10,3) NOT NULL DEFAULT 0,
  `p24`  decimal(10,3) NOT NULL DEFAULT 0,
  `p25`  decimal(10,3) NOT NULL DEFAULT 0,
  `p26`  decimal(10,3) NOT NULL DEFAULT 0,
  `p27`  decimal(10,3) NOT NULL DEFAULT 0,
  `p28`  decimal(10,3) NOT NULL DEFAULT 0,
  `p29`  decimal(10,3) NOT NULL DEFAULT 0,
  `p30`  decimal(10,3) NOT NULL DEFAULT 0,
  `p31`  decimal(10,3) NOT NULL DEFAULT 0,
  `p32`  decimal(10,3) NOT NULL DEFAULT 0,
  `p33`  decimal(10,3) NOT NULL DEFAULT 0,
  `p34`  decimal(10,3) NOT NULL DEFAULT 0,
  `p35`  decimal(10,3) NOT NULL DEFAULT 0,
  `p36`  decimal(10,3) NOT NULL DEFAULT 0,
  `p37`  decimal(10,3) NOT NULL DEFAULT 0,
  `p38`  decimal(10,3) NOT NULL DEFAULT 0,
  `p39`  decimal(10,3) NOT NULL DEFAULT 0,
  `p40`  decimal(10,3) NOT NULL DEFAULT 0,
  `p41`  decimal(10,3) NOT NULL DEFAULT 0,
  `p42`  decimal(10,3) NOT NULL DEFAULT 0,
  `p43`  decimal(10,3) NOT NULL DEFAULT 0,
  `p44`  decimal(10,3) NOT NULL DEFAULT 0,
  `p45`  decimal(10,3) NOT NULL DEFAULT 0,
  `p46`  decimal(10,3) NOT NULL DEFAULT 0,
  `p47`  decimal(10,3) NOT NULL DEFAULT 0,
  `p48`  decimal(10,3) NOT NULL DEFAULT 0,
  `p49`  decimal(10,3) NOT NULL DEFAULT 0,
  `p50`  decimal(10,3) NOT NULL DEFAULT 0,
  `p51`  decimal(10,3) NOT NULL DEFAULT 0,
  `p52`  decimal(10,3) NOT NULL DEFAULT 0,
  `p53`  decimal(10,3) NOT NULL DEFAULT 0,
  `p54`  decimal(10,3) NOT NULL DEFAULT 0,
  `p55`  decimal(10,3) NOT NULL DEFAULT 0,
  `p56`  decimal(10,3) NOT NULL DEFAULT 0,
  `p57`  decimal(10,3) NOT NULL DEFAULT 0,
  `p58`  decimal(10,3) NOT NULL DEFAULT 0,
  `p59`  decimal(10,3) NOT NULL DEFAULT 0,
  `p60`  decimal(10,3) NOT NULL DEFAULT 0,
  `p61`  decimal(10,3) NOT NULL DEFAULT 0,
  `p62`  decimal(10,3) NOT NULL DEFAULT 0,
  `p63`  decimal(10,3) NOT NULL DEFAULT 0,
  `p64`  decimal(10,3) NOT NULL DEFAULT 0,
  `p65`  decimal(10,3) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

-- ============================================================
-- End of dump — 10 tables total:
--   dealer_data
--   users
--   customer_data
--   inverter_data
--   inverter_data_now
--   inverter_data_graph_day      (288 x 5-min interval columns)
--   inverter_data_graph_month    (31 daily columns)
--   inverter_data_graph_year     (12 monthly columns)
--   inverter_data_graph_total    (year_15 – year_75)
--   inverter_total_data          (p15 – p65, legacy)
-- ============================================================
