-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: May 16, 2025 at 07:23 AM
-- Server version: 10.6.21-MariaDB-cll-lve
-- PHP Version: 8.3.15

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `index_solar`
--

-- --------------------------------------------------------

--
-- Table structure for table `customer_data`
--

CREATE TABLE `customer_data` (
  `Serial` varchar(32) NOT NULL,
  `Customer` varchar(100) DEFAULT NULL,
  `Today` float DEFAULT NULL,
  `Month` float DEFAULT NULL,
  `Year` float DEFAULT NULL,
  `Total` float DEFAULT NULL,
  `Fault` int(11) DEFAULT NULL,
  `Va` float DEFAULT NULL,
  `Ia` float DEFAULT NULL,
  `Ip` float DEFAULT NULL,
  `Vp` float DEFAULT NULL,
  `f` float DEFAULT NULL,
  `T` float DEFAULT NULL,
  `P` float DEFAULT NULL,
  `Time` time DEFAULT NULL,
  `Date` date DEFAULT NULL,
  `Packet` int(11) DEFAULT NULL,
  `model` varchar(50) DEFAULT NULL,
  `phase` int(11) DEFAULT NULL,
  `string` int(11) DEFAULT NULL,
  `ManfDate` date DEFAULT NULL,
  `InstDate` date DEFAULT NULL,
  `mainslowcut` float DEFAULT NULL,
  `mainshighcut` float DEFAULT NULL,
  `fhighcut` float DEFAULT NULL,
  `flowcut` float DEFAULT NULL,
  `islanddelay` int(11) DEFAULT NULL,
  `restartdelay` int(11) DEFAULT NULL,
  `Addrl1` varchar(255) DEFAULT NULL,
  `Addrl2` varchar(255) DEFAULT NULL,
  `City` varchar(100) DEFAULT NULL,
  `District` varchar(100) DEFAULT NULL,
  `State` varchar(100) DEFAULT NULL,
  `PIN` varchar(10) DEFAULT NULL,
  `Phone` varchar(15) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Appuser` varchar(50) DEFAULT NULL,
  `Apppass` varchar(50) DEFAULT NULL,
  `Protocol` varchar(10) DEFAULT NULL,
  `Host` varchar(100) DEFAULT NULL,
  `File` varchar(100) DEFAULT NULL,
  `echo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `customer_data`
--

INSERT INTO `customer_data` (`Serial`, `Customer`, `Today`, `Month`, `Year`, `Total`, `Fault`, `Va`, `Ia`, `Ip`, `Vp`, `f`, `T`, `P`, `Time`, `Date`, `Packet`, `model`, `phase`, `string`, `ManfDate`, `InstDate`, `mainslowcut`, `mainshighcut`, `fhighcut`, `flowcut`, `islanddelay`, `restartdelay`, `Addrl1`, `Addrl2`, `City`, `District`, `State`, `PIN`, `Phone`, `Email`, `Appuser`, `Apppass`, `Protocol`, `Host`, `File`, `echo`) VALUES
('INV001', 'Mathew K', 16.3, 31.5, 31.5, 57.8, 7, 240, 0, 0.08, 92, 50, 40, 0, '18:41:11', '2025-05-16', 410, '3.3', 1, 1, '2025-01-01', '2025-02-01', 170, 265, 52.5, 48.5, 20, 60, 'Kallarackal', 'Thankalam Bypass road', 'Kothamangalam', 'Ernakulam', 'Kerala', '686691', '9495428095', 'kmathewmace@gmail.com', 'D122', 'mathew', 'http', 'indexsolar.co.in', '/post_data.php', NULL),
('INV111', 'Lalu', 12.5, 320, 2890.5, 20000, 5, 230.5, 5.2, 6.4, 310.7, 50.1, 38.2, 3050, '14:25:36', '2025-05-12', 1023, '3.3', 1, 2, '2023-03-15', '2023-04-01', 185, 270, 52, 48, 3, 70, 'St. George Road', 'Near Post Office', 'Kothamangalam', 'Ernakulam', 'Kerala', '686691', '9447000001', 'jacob@example.com', 'D123', 'secret123', 'https', 'www.indexsolar.co.in', 'submit_data.php', '<p>mainslowcut=185</p><p>mainshighcut=270</p><p>flowcut=48</p><p>fhighcut=52</p><p>restartdelay=70</p>'),
('INV123456', 'Jacob Mathew', 12.5, 320, 2890.5, 30500.8, 5, 230.5, 5.2, 6.4, 310.7, 50.1, 38.2, 3050, '14:25:36', '2025-05-12', 1023, '5', 1, 2, '2023-03-15', '2023-04-01', 180, 270, 52, 48, 3, 30, 'St. George Road', 'Near Post Office', 'Kothamangalam', 'Ernakulam', 'Kerala', '686691', '9447000000', 'jacob@example.com', 'D123', 'secret123', 'https', 'www.indexsolar.co.in', 'submit_data.php', ''),
('INV123457', 'Jacob Mathew', 12.5, 320, 2890.5, 20000, 5, 230.5, 5.2, 6.4, 310.7, 50.1, 38.2, 3050, '14:25:36', '2025-05-12', 1023, '3.3', 1, 2, '2023-03-15', '2023-04-01', 180, 270, 52, 48, 3, 30, 'St. George Road', 'Near Post Office', 'Kothamangalam', 'Ernakulam', 'Kerala', '686691', '9447000000', 'jacob@example.com', 'D123', 'secret123', 'https', 'www.indexsolar.co.in', 'submit_data.php', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `dealer_data`
--

CREATE TABLE `dealer_data` (
  `dealer_code` varchar(20) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `name` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `dealer_data`
--

INSERT INTO `dealer_data` (`dealer_code`, `phone`, `name`, `password`) VALUES
('D122', '9446611160', 'Babu', 'Babu123'),
('D123', '9446611161', 'Ramu', 'ramu123');

-- --------------------------------------------------------

--
-- Table structure for table `invdata`
--

CREATE TABLE `invdata` (
  `data` int(11) NOT NULL,
  `custname` varchar(50) NOT NULL,
  `serialno` varchar(50) NOT NULL,
  `today` decimal(10,0) NOT NULL,
  `month` decimal(10,0) NOT NULL,
  `year` decimal(10,0) NOT NULL,
  `total` decimal(10,0) NOT NULL,
  `fault` int(11) NOT NULL,
  `va` int(11) NOT NULL,
  `ia` int(11) NOT NULL,
  `ip` int(11) NOT NULL,
  `vp` int(11) NOT NULL,
  `f` int(11) NOT NULL,
  `t` int(11) NOT NULL,
  `p` int(11) NOT NULL,
  `time` varchar(10) NOT NULL,
  `date` varchar(10) NOT NULL,
  `packet` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `invdata`
--

INSERT INTO `invdata` (`data`, `custname`, `serialno`, `today`, `month`, `year`, `total`, `fault`, `va`, `ia`, `ip`, `vp`, `f`, `t`, `p`, `time`, `date`, `packet`) VALUES
(0, 'Jacob', '0', 10, 91, 394, 457, 0, 247, 13, 12, 270, 50, 56, 3224, '12:56:22', '06/05/25', 19),
(0, 'Jacob', '0', 10, 91, 394, 457, 0, 247, 13, 12, 270, 50, 56, 3224, '12:56:22', '06/05/25', 19),
(0, 'Basil', '123456', 10, 91, 394, 457, 0, 247, 13, 12, 270, 50, 56, 3224, '12:56:22', '06/05/25', 19),
(0, 'Basil', '123456', 10, 91, 394, 457, 0, 247, 13, 12, 270, 50, 56, 3224, '12:56:22', '06/05/25', 19);

-- --------------------------------------------------------

--
-- Table structure for table `inverter_data`
--

CREATE TABLE `inverter_data` (
  `serial` varchar(50) CHARACTER SET ascii COLLATE ascii_general_nopad_ci NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`data`))
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `inverter_data`
--

INSERT INTO `inverter_data` (`serial`, `data`) VALUES
('0', '{\n    \"Data\": \"0\",\n    \"Customer\": \"Mathew K\",\n    \"Serial\": \"0\",\n    \"Today\": \"0.0\",\n    \"Month\": \"0.0\",\n    \"Year\": \"0.0\",\n    \"Total\": \"0.0\",\n    \"Fault\": \"7\",\n    \"Va\": \"235\",\n    \"Ia\": \"0.00\",\n    \"Ip\": \"0.00\",\n    \"Vp\": \"24\",\n    \"f\": \"50.1\",\n    \"T\": \"45\",\n    \"P\": \"925\",\n    \"Time\": \"08:20:14\",\n    \"Date\": \"13\\/05\\/25\",\n    \"Packet\": \"12\"\n}'),
('INV001', '{\n    \"Data\": \"0\",\n    \"Customer\": \"Mathew K\",\n    \"Serial\": \"INV001\",\n    \"Today\": \"16.3\",\n    \"Month\": \"31.5\",\n    \"Year\": \"31.5\",\n    \"Total\": \"57.8\",\n    \"Fault\": \"7\",\n    \"Va\": \"240\",\n    \"Ia\": \"0.00\",\n    \"Ip\": \"0.08\",\n    \"Vp\": \"92\",\n    \"f\": \"50.0\",\n    \"T\": \"40\",\n    \"P\": \"0\",\n    \"Time\": \"18:41:11\",\n    \"Date\": \"16\\/05\\/25\",\n    \"Packet\": \"410\"\n}'),
('SN001', '{\r\n    \"Data\": \"0\",\r\n    \"Customer\": \"Naveen\",\r\n    \"Serial\": \"SN001\",\r\n    \"Today\": \"11.3\",\r\n    \"Month\": \"125.9\",\r\n    \"Year\": \"429.2\",\r\n    \"Total\": \"492.2\",\r\n    \"Fault\": \"0\",\r\n    \"Va\": \"240\",\r\n    \"Ia\": \"9.36\",\r\n    \"Ip\": \"9.00\",\r\n    \"Vp\": \"255\",\r\n    \"f\": \"50.2\",\r\n    \"T\": \"53\",\r\n    \"P\": \"2448\",\r\n    \"Time\": \"14:46:43\",\r\n    \"Date\": \"08/05/25\",\r\n    \"Packet\": \"114\"\r\n  }'),
('SN12345678', '{\n    \"Data\": \"0\",\n    \"Customer\": \"Jacob\",\n    \"Serial\": \"SN12345678\",\n    \"Today\": \"11.3\",\n    \"Month\": \"125.9\",\n    \"Year\": \"429.2\",\n    \"Total\": \"492.2\",\n    \"Fault\": \"0\",\n    \"Va\": \"240\",\n    \"Ia\": \"9.36\",\n    \"Ip\": \"9.00\",\n    \"Vp\": \"255\",\n    \"f\": \"50.2\",\n    \"T\": \"53\",\n    \"P\": \"2448\",\n    \"Time\": \"14:46:43\",\n    \"Date\": \"08/05/25\",\n    \"Packet\": \"114\"\n  }');

-- --------------------------------------------------------

--
-- Table structure for table `inverter_data_graph_day`
--

CREATE TABLE `inverter_data_graph_day` (
  `id` varchar(20) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `p0000` int(11) DEFAULT NULL,
  `p0005` int(11) DEFAULT NULL,
  `p0010` int(11) DEFAULT NULL,
  `p0015` int(11) DEFAULT NULL,
  `p0020` int(11) DEFAULT NULL,
  `p0025` int(11) DEFAULT NULL,
  `p0030` int(11) DEFAULT NULL,
  `p0035` int(11) DEFAULT NULL,
  `p0040` int(11) DEFAULT NULL,
  `p0045` int(11) DEFAULT NULL,
  `p0050` int(11) DEFAULT NULL,
  `p0055` int(11) DEFAULT NULL,
  `p0100` int(11) DEFAULT NULL,
  `p0105` int(11) DEFAULT NULL,
  `p0110` int(11) DEFAULT NULL,
  `p0115` int(11) DEFAULT NULL,
  `p0120` int(11) DEFAULT NULL,
  `p0125` int(11) DEFAULT NULL,
  `p0130` int(11) DEFAULT NULL,
  `p0135` int(11) DEFAULT NULL,
  `p0140` int(11) DEFAULT NULL,
  `p0145` int(11) DEFAULT NULL,
  `p0150` int(11) DEFAULT NULL,
  `p0155` int(11) DEFAULT NULL,
  `p0200` int(11) DEFAULT NULL,
  `p0205` int(11) DEFAULT NULL,
  `p0210` int(11) DEFAULT NULL,
  `p0215` int(11) DEFAULT NULL,
  `p0220` int(11) DEFAULT NULL,
  `p0225` int(11) DEFAULT NULL,
  `p0230` int(11) DEFAULT NULL,
  `p0235` int(11) DEFAULT NULL,
  `p0240` int(11) DEFAULT NULL,
  `p0245` int(11) DEFAULT NULL,
  `p0250` int(11) DEFAULT NULL,
  `p0255` int(11) DEFAULT NULL,
  `p0300` int(11) DEFAULT NULL,
  `p0305` int(11) DEFAULT NULL,
  `p0310` int(11) DEFAULT NULL,
  `p0315` int(11) DEFAULT NULL,
  `p0320` int(11) DEFAULT NULL,
  `p0325` int(11) DEFAULT NULL,
  `p0330` int(11) DEFAULT NULL,
  `p0335` int(11) DEFAULT NULL,
  `p0340` int(11) DEFAULT NULL,
  `p0345` int(11) DEFAULT NULL,
  `p0350` int(11) DEFAULT NULL,
  `p0355` int(11) DEFAULT NULL,
  `p0400` int(11) DEFAULT NULL,
  `p0405` int(11) DEFAULT NULL,
  `p0410` int(11) DEFAULT NULL,
  `p0415` int(11) DEFAULT NULL,
  `p0420` int(11) DEFAULT NULL,
  `p0425` int(11) DEFAULT NULL,
  `p0430` int(11) DEFAULT NULL,
  `p0435` int(11) DEFAULT NULL,
  `p0440` int(11) DEFAULT NULL,
  `p0445` int(11) DEFAULT NULL,
  `p0450` int(11) DEFAULT NULL,
  `p0455` int(11) DEFAULT NULL,
  `p0500` int(11) DEFAULT NULL,
  `p0505` int(11) DEFAULT NULL,
  `p0510` int(11) DEFAULT NULL,
  `p0515` int(11) DEFAULT NULL,
  `p0520` int(11) DEFAULT NULL,
  `p0525` int(11) DEFAULT NULL,
  `p0530` int(11) DEFAULT NULL,
  `p0535` int(11) DEFAULT NULL,
  `p0540` int(11) DEFAULT NULL,
  `p0545` int(11) DEFAULT NULL,
  `p0550` int(11) DEFAULT NULL,
  `p0555` int(11) DEFAULT NULL,
  `p0600` int(11) DEFAULT NULL,
  `p0605` int(11) DEFAULT NULL,
  `p0610` int(11) DEFAULT NULL,
  `p0615` int(11) DEFAULT NULL,
  `p0620` int(11) DEFAULT NULL,
  `p0625` int(11) DEFAULT NULL,
  `p0630` int(11) DEFAULT NULL,
  `p0635` int(11) DEFAULT NULL,
  `p0640` int(11) DEFAULT NULL,
  `p0645` int(11) DEFAULT NULL,
  `p0650` int(11) DEFAULT NULL,
  `p0655` int(11) DEFAULT NULL,
  `p0700` int(11) DEFAULT NULL,
  `p0705` int(11) DEFAULT NULL,
  `p0710` int(11) DEFAULT NULL,
  `p0715` int(11) DEFAULT NULL,
  `p0720` int(11) DEFAULT NULL,
  `p0725` int(11) DEFAULT NULL,
  `p0730` int(11) DEFAULT NULL,
  `p0735` int(11) DEFAULT NULL,
  `p0740` int(11) DEFAULT NULL,
  `p0745` int(11) DEFAULT NULL,
  `p0750` int(11) DEFAULT NULL,
  `p0755` int(11) DEFAULT NULL,
  `p0800` int(11) DEFAULT NULL,
  `p0805` int(11) DEFAULT NULL,
  `p0810` int(11) DEFAULT NULL,
  `p0815` int(11) DEFAULT NULL,
  `p0820` int(11) DEFAULT NULL,
  `p0825` int(11) DEFAULT NULL,
  `p0830` int(11) DEFAULT NULL,
  `p0835` int(11) DEFAULT NULL,
  `p0840` int(11) DEFAULT NULL,
  `p0845` int(11) DEFAULT NULL,
  `p0850` int(11) DEFAULT NULL,
  `p0855` int(11) DEFAULT NULL,
  `p0900` int(11) DEFAULT NULL,
  `p0905` int(11) DEFAULT NULL,
  `p0910` int(11) DEFAULT NULL,
  `p0915` int(11) DEFAULT NULL,
  `p0920` int(11) DEFAULT NULL,
  `p0925` int(11) DEFAULT NULL,
  `p0930` int(11) DEFAULT NULL,
  `p0935` int(11) DEFAULT NULL,
  `p0940` int(11) DEFAULT NULL,
  `p0945` int(11) DEFAULT NULL,
  `p0950` int(11) DEFAULT NULL,
  `p0955` int(11) DEFAULT NULL,
  `p1000` int(11) DEFAULT NULL,
  `p1005` int(11) DEFAULT NULL,
  `p1010` int(11) DEFAULT NULL,
  `p1015` int(11) DEFAULT NULL,
  `p1020` int(11) DEFAULT NULL,
  `p1025` int(11) DEFAULT NULL,
  `p1030` int(11) DEFAULT NULL,
  `p1035` int(11) DEFAULT NULL,
  `p1040` int(11) DEFAULT NULL,
  `p1045` int(11) DEFAULT NULL,
  `p1050` int(11) DEFAULT NULL,
  `p1055` int(11) DEFAULT NULL,
  `p1100` int(11) DEFAULT NULL,
  `p1105` int(11) DEFAULT NULL,
  `p1110` int(11) DEFAULT NULL,
  `p1115` int(11) DEFAULT NULL,
  `p1120` int(11) DEFAULT NULL,
  `p1125` int(11) DEFAULT NULL,
  `p1130` int(11) DEFAULT NULL,
  `p1135` int(11) DEFAULT NULL,
  `p1140` int(11) DEFAULT NULL,
  `p1145` int(11) DEFAULT NULL,
  `p1150` int(11) DEFAULT NULL,
  `p1155` int(11) DEFAULT NULL,
  `p1200` int(11) DEFAULT NULL,
  `p1205` int(11) DEFAULT NULL,
  `p1210` int(11) DEFAULT NULL,
  `p1215` int(11) DEFAULT NULL,
  `p1220` int(11) DEFAULT NULL,
  `p1225` int(11) DEFAULT NULL,
  `p1230` int(11) DEFAULT NULL,
  `p1235` int(11) DEFAULT NULL,
  `p1240` int(11) DEFAULT NULL,
  `p1245` int(11) DEFAULT NULL,
  `p1250` int(11) DEFAULT NULL,
  `p1255` int(11) DEFAULT NULL,
  `p1300` int(11) DEFAULT NULL,
  `p1305` int(11) DEFAULT NULL,
  `p1310` int(11) DEFAULT NULL,
  `p1315` int(11) DEFAULT NULL,
  `p1320` int(11) DEFAULT NULL,
  `p1325` int(11) DEFAULT NULL,
  `p1330` int(11) DEFAULT NULL,
  `p1335` int(11) DEFAULT NULL,
  `p1340` int(11) DEFAULT NULL,
  `p1345` int(11) DEFAULT NULL,
  `p1350` int(11) DEFAULT NULL,
  `p1355` int(11) DEFAULT NULL,
  `p1400` int(11) DEFAULT NULL,
  `p1405` int(11) DEFAULT NULL,
  `p1410` int(11) DEFAULT NULL,
  `p1415` int(11) DEFAULT NULL,
  `p1420` int(11) DEFAULT NULL,
  `p1425` int(11) DEFAULT NULL,
  `p1430` int(11) DEFAULT NULL,
  `p1435` int(11) DEFAULT NULL,
  `p1440` int(11) DEFAULT NULL,
  `p1445` int(11) DEFAULT NULL,
  `p1450` int(11) DEFAULT NULL,
  `p1455` int(11) DEFAULT NULL,
  `p1500` int(11) DEFAULT NULL,
  `p1505` int(11) DEFAULT NULL,
  `p1510` int(11) DEFAULT NULL,
  `p1515` int(11) DEFAULT NULL,
  `p1520` int(11) DEFAULT NULL,
  `p1525` int(11) DEFAULT NULL,
  `p1530` int(11) DEFAULT NULL,
  `p1535` int(11) DEFAULT NULL,
  `p1540` int(11) DEFAULT NULL,
  `p1545` int(11) DEFAULT NULL,
  `p1550` int(11) DEFAULT NULL,
  `p1555` int(11) DEFAULT NULL,
  `p1600` int(11) DEFAULT NULL,
  `p1605` int(11) DEFAULT NULL,
  `p1610` int(11) DEFAULT NULL,
  `p1615` int(11) DEFAULT NULL,
  `p1620` int(11) DEFAULT NULL,
  `p1625` int(11) DEFAULT NULL,
  `p1630` int(11) DEFAULT NULL,
  `p1635` int(11) DEFAULT NULL,
  `p1640` int(11) DEFAULT NULL,
  `p1645` int(11) DEFAULT NULL,
  `p1650` int(11) DEFAULT NULL,
  `p1655` int(11) DEFAULT NULL,
  `p1700` int(11) DEFAULT NULL,
  `p1705` int(11) DEFAULT NULL,
  `p1710` int(11) DEFAULT NULL,
  `p1715` int(11) DEFAULT NULL,
  `p1720` int(11) DEFAULT NULL,
  `p1725` int(11) DEFAULT NULL,
  `p1730` int(11) DEFAULT NULL,
  `p1735` int(11) DEFAULT NULL,
  `p1740` int(11) DEFAULT NULL,
  `p1745` int(11) DEFAULT NULL,
  `p1750` int(11) DEFAULT NULL,
  `p1755` int(11) DEFAULT NULL,
  `p1800` int(11) DEFAULT NULL,
  `p1805` int(11) DEFAULT NULL,
  `p1810` int(11) DEFAULT NULL,
  `p1815` int(11) DEFAULT NULL,
  `p1820` int(11) DEFAULT NULL,
  `p1825` int(11) DEFAULT NULL,
  `p1830` int(11) DEFAULT NULL,
  `p1835` int(11) DEFAULT NULL,
  `p1840` int(11) DEFAULT NULL,
  `p1845` int(11) DEFAULT NULL,
  `p1850` int(11) DEFAULT NULL,
  `p1855` int(11) DEFAULT NULL,
  `p1900` int(11) DEFAULT NULL,
  `p1905` int(11) DEFAULT NULL,
  `p1910` int(11) DEFAULT NULL,
  `p1915` int(11) DEFAULT NULL,
  `p1920` int(11) DEFAULT NULL,
  `p1925` int(11) DEFAULT NULL,
  `p1930` int(11) DEFAULT NULL,
  `p1935` int(11) DEFAULT NULL,
  `p1940` int(11) DEFAULT NULL,
  `p1945` int(11) DEFAULT NULL,
  `p1950` int(11) DEFAULT NULL,
  `p1955` int(11) DEFAULT NULL,
  `p2000` int(11) DEFAULT NULL,
  `p2005` int(11) DEFAULT NULL,
  `p2010` int(11) DEFAULT NULL,
  `p2015` int(11) DEFAULT NULL,
  `p2020` int(11) DEFAULT NULL,
  `p2025` int(11) DEFAULT NULL,
  `p2030` int(11) DEFAULT NULL,
  `p2035` int(11) DEFAULT NULL,
  `p2040` int(11) DEFAULT NULL,
  `p2045` int(11) DEFAULT NULL,
  `p2050` int(11) DEFAULT NULL,
  `p2055` int(11) DEFAULT NULL,
  `p2100` int(11) DEFAULT NULL,
  `p2105` int(11) DEFAULT NULL,
  `p2110` int(11) DEFAULT NULL,
  `p2115` int(11) DEFAULT NULL,
  `p2120` int(11) DEFAULT NULL,
  `p2125` int(11) DEFAULT NULL,
  `p2130` int(11) DEFAULT NULL,
  `p2135` int(11) DEFAULT NULL,
  `p2140` int(11) DEFAULT NULL,
  `p2145` int(11) DEFAULT NULL,
  `p2150` int(11) DEFAULT NULL,
  `p2155` int(11) DEFAULT NULL,
  `p2200` int(11) DEFAULT NULL,
  `p2205` int(11) DEFAULT NULL,
  `p2210` int(11) DEFAULT NULL,
  `p2215` int(11) DEFAULT NULL,
  `p2220` int(11) DEFAULT NULL,
  `p2225` int(11) DEFAULT NULL,
  `p2230` int(11) DEFAULT NULL,
  `p2235` int(11) DEFAULT NULL,
  `p2240` int(11) DEFAULT NULL,
  `p2245` int(11) DEFAULT NULL,
  `p2250` int(11) DEFAULT NULL,
  `p2255` int(11) DEFAULT NULL,
  `p2300` int(11) DEFAULT NULL,
  `p2305` int(11) DEFAULT NULL,
  `p2310` int(11) DEFAULT NULL,
  `p2315` int(11) DEFAULT NULL,
  `p2320` int(11) DEFAULT NULL,
  `p2325` int(11) DEFAULT NULL,
  `p2330` int(11) DEFAULT NULL,
  `p2335` int(11) DEFAULT NULL,
  `p2340` int(11) DEFAULT NULL,
  `p2345` int(11) DEFAULT NULL,
  `p2350` int(11) DEFAULT NULL,
  `p2355` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `inverter_data_graph_day`
--

INSERT INTO `inverter_data_graph_day` (`id`, `p0000`, `p0005`, `p0010`, `p0015`, `p0020`, `p0025`, `p0030`, `p0035`, `p0040`, `p0045`, `p0050`, `p0055`, `p0100`, `p0105`, `p0110`, `p0115`, `p0120`, `p0125`, `p0130`, `p0135`, `p0140`, `p0145`, `p0150`, `p0155`, `p0200`, `p0205`, `p0210`, `p0215`, `p0220`, `p0225`, `p0230`, `p0235`, `p0240`, `p0245`, `p0250`, `p0255`, `p0300`, `p0305`, `p0310`, `p0315`, `p0320`, `p0325`, `p0330`, `p0335`, `p0340`, `p0345`, `p0350`, `p0355`, `p0400`, `p0405`, `p0410`, `p0415`, `p0420`, `p0425`, `p0430`, `p0435`, `p0440`, `p0445`, `p0450`, `p0455`, `p0500`, `p0505`, `p0510`, `p0515`, `p0520`, `p0525`, `p0530`, `p0535`, `p0540`, `p0545`, `p0550`, `p0555`, `p0600`, `p0605`, `p0610`, `p0615`, `p0620`, `p0625`, `p0630`, `p0635`, `p0640`, `p0645`, `p0650`, `p0655`, `p0700`, `p0705`, `p0710`, `p0715`, `p0720`, `p0725`, `p0730`, `p0735`, `p0740`, `p0745`, `p0750`, `p0755`, `p0800`, `p0805`, `p0810`, `p0815`, `p0820`, `p0825`, `p0830`, `p0835`, `p0840`, `p0845`, `p0850`, `p0855`, `p0900`, `p0905`, `p0910`, `p0915`, `p0920`, `p0925`, `p0930`, `p0935`, `p0940`, `p0945`, `p0950`, `p0955`, `p1000`, `p1005`, `p1010`, `p1015`, `p1020`, `p1025`, `p1030`, `p1035`, `p1040`, `p1045`, `p1050`, `p1055`, `p1100`, `p1105`, `p1110`, `p1115`, `p1120`, `p1125`, `p1130`, `p1135`, `p1140`, `p1145`, `p1150`, `p1155`, `p1200`, `p1205`, `p1210`, `p1215`, `p1220`, `p1225`, `p1230`, `p1235`, `p1240`, `p1245`, `p1250`, `p1255`, `p1300`, `p1305`, `p1310`, `p1315`, `p1320`, `p1325`, `p1330`, `p1335`, `p1340`, `p1345`, `p1350`, `p1355`, `p1400`, `p1405`, `p1410`, `p1415`, `p1420`, `p1425`, `p1430`, `p1435`, `p1440`, `p1445`, `p1450`, `p1455`, `p1500`, `p1505`, `p1510`, `p1515`, `p1520`, `p1525`, `p1530`, `p1535`, `p1540`, `p1545`, `p1550`, `p1555`, `p1600`, `p1605`, `p1610`, `p1615`, `p1620`, `p1625`, `p1630`, `p1635`, `p1640`, `p1645`, `p1650`, `p1655`, `p1700`, `p1705`, `p1710`, `p1715`, `p1720`, `p1725`, `p1730`, `p1735`, `p1740`, `p1745`, `p1750`, `p1755`, `p1800`, `p1805`, `p1810`, `p1815`, `p1820`, `p1825`, `p1830`, `p1835`, `p1840`, `p1845`, `p1850`, `p1855`, `p1900`, `p1905`, `p1910`, `p1915`, `p1920`, `p1925`, `p1930`, `p1935`, `p1940`, `p1945`, `p1950`, `p1955`, `p2000`, `p2005`, `p2010`, `p2015`, `p2020`, `p2025`, `p2030`, `p2035`, `p2040`, `p2045`, `p2050`, `p2055`, `p2100`, `p2105`, `p2110`, `p2115`, `p2120`, `p2125`, `p2130`, `p2135`, `p2140`, `p2145`, `p2150`, `p2155`, `p2200`, `p2205`, `p2210`, `p2215`, `p2220`, `p2225`, `p2230`, `p2235`, `p2240`, `p2245`, `p2250`, `p2255`, `p2300`, `p2305`, `p2310`, `p2315`, `p2320`, `p2325`, `p2330`, `p2335`, `p2340`, `p2345`, `p2350`, `p2355`) VALUES
('0_100515', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 71, 143, 215, 287, 359, 430, 502, 573, 643, 714, 784, 854, 923, 992, 1060, 1128, 1196, 1262, 1329, 1394, 1459, 1523, 1587, 1649, 1711, 1773, 1833, 1892, 1951, 2008, 2065, 2121, 2175, 2229, 2281, 2333, 2383, 2433, 2481, 2527, 2573, 2618, 2661, 2703, 2743, 2783, 2821, 2857, 2893, 2927, 2959, 2990, 3020, 3048, 3075, 3100, 3124, 3147, 3168, 3187, 3205, 3221, 3236, 3249, 3261, 3271, 3280, 3287, 3292, 3296, 3299, 3300, 3299, 3296, 3292, 3287, 3280, 3271, 3261, 3249, 3236, 3221, 3205, 3187, 3168, 3147, 3124, 3100, 3075, 3048, 3020, 2990, 2959, 2927, 2893, 2857, 2821, 2783, 2743, 2703, 2661, 2618, 2573, 2527, 2481, 2433, 2383, 2333, 2281, 2229, 2175, 2121, 2065, 2008, 1951, 1892, 1833, 1773, 1711, 1649, 1587, 1523, 1459, 1394, 1329, 1262, 1196, 1128, 1060, 992, 923, 854, 784, 714, 643, 573, 502, 430, 359, 287, 215, 143, 71, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('0_101', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
('0_110525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2788, 2813, 2908, 2925, 3099, 3099, 3072, 1806, 1752, 977, 3168, 1194, 2811, 3302, 3143, 3202, 1898, 3309, 3300, 3211, 3153, 3171, 3199, 2157, 3166, 3222, 2242, 2182, 2548, 3171, 3129, 3057, 3070, 2533, 2037, 1635, 3099, 2405, 950, 1536, 2858, 2369, 1003, 1079, 861, 838, 1344, 1852, 2815, 1900, 2713, 2114, 2244, 2252, 2115, 1996, 1945, 1881, 1749, 1655, 1601, 1534, 1415, 1257, 1240, 925, 923, 844, 733, 794, 786, 562, 642, 634, 595, 577, 541, 496, 455, 435, 391, 363, 325, 286, 252, 227, 200, 170, 144, 115, 91, 71, 48, 25, 2, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('0_120525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 17, 42, 118, 171, 143, 158, 260, 187, 93, 91, 111, 201, 221, 315, 353, 335, 340, 405, 406, 448, 594, 799, 709, 658, 887, 970, 606, 794, 937, 1071, 1089, 1498, 1653, 1730, 1800, 1817, 1871, 1947, 2017, 2085, 2131, 2218, 2307, 2458, 2684, 2684, 2937, 2035, 800, 874, 2749, 2783, 3067, 2505, 2658, 1475, 816, 1216, 2612, 2110, 2980, 2791, 3163, 3122, 3213, 3033, 3024, 3309, 3304, 3184, 2776, 1041, 964, 1686, 1915, 3303, 3134, 3167, 3034, 3034, 2947, 2959, 2888, 2951, 2956, 2910, 2965, 2927, 2940, 2430, 1316, 978, 930, 929, 1656, 2146, 946, 617, 443, 443, 0, 329, 327, 395, 184, 0, 0, 0, 0, 0, 650, 2012, 2156, 1921, 1879, 1871, 1757, 1538, 294, 804, 999, 951, 1171, 1351, 1283, 1145, 1021, 798, 557, 416, 345, 330, 304, 284, 261, 236, 212, 184, 121, 98, 81, 72, 59, 49, 37, 37, 3, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('0_130525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 4, 25, 40, 57, 75, 91, 102, 114, 132, 191, 201, 249, 369, 359, 329, 315, 424, 509, 565, 617, 626, 706, 954, 954, 925, 925, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001_130525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1193, 1241, 1048, 1265, 1315, 1302, 1469, 1674, 1734, 1416, 916, 908, 1028, 890, 979, 1853, 2101, 2028, 2549, 1645, 1716, 2318, 2298, 1958, 2633, 2606, 2610, 2783, 2669, 1139, 2419, 2564, 2557, 602, 0, 0, 2479, 2239, 1937, 3275, 3132, 2071, 1418, 1099, 2155, 2670, 2931, 2305, 3003, 3279, 3226, 1869, 1921, 2390, 3305, 3254, 2671, 2992, 1155, 651, 1351, 3172, 2195, 1269, 2877, 2059, 2136, 1184, 340, 962, 2743, 2536, 1821, 1558, 2146, 1286, 1390, 1445, 1888, 2749, 2307, 2629, 2215, 1379, 643, 444, 309, 291, 391, 364, 283, 226, 211, 193, 188, 180, 167, 160, 157, 159, 158, 157, 158, 153, 148, 127, 108, 80, 49, 58, 57, 39, 27, 24, 21, 12, 3, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001_140525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 11, 28, 41, 57, 70, 87, 109, 113, 136, 146, 192, 312, 291, 277, 452, 612, 735, 762, 563, 621, 581, 406, 344, 335, 349, 372, 401, 425, 495, 802, 962, 1144, 1414, 1540, 1685, 1188, 736, 1805, 1858, 1967, 2016, 2097, 2200, 2291, 2319, 2346, 2375, 2410, 2510, 2546, 2565, 2646, 2611, 2329, 1021, 2255, 2540, 964, 1945, 2804, 2926, 2770, 2140, 2225, 2880, 2765, 3008, 3052, 2997, 1196, 3166, 3204, 3215, 2788, 2875, 3281, 1549, 1635, 1414, 1496, 2899, 1779, 2202, 1707, 3230, 3308, 1794, 942, 876, 913, 1072, 1269, 1163, 941, 1073, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 306, 385, 292, 57, 190, 150, 105, 76, 58, 57, 55, 54, 55, 39, 16, 0, 0, 0, 3, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001_150525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 128, 164, 197, 235, 275, 314, 349, 392, 442, 493, 549, 618, 676, 736, 770, 794, 779, 766, 800, 847, 894, 909, 931, 1086, 1148, 1151, 1188, 582, 1557, 1757, 1502, 1284, 1874, 1852, 1839, 1900, 2079, 2217, 2235, 2282, 1312, 1856, 1337, 2411, 1525, 2908, 3064, 2955, 2925, 3042, 3129, 2632, 1727, 1190, 2329, 2885, 972, 2518, 2705, 2805, 1889, 3164, 3021, 2994, 2635, 3160, 1390, 1129, 2928, 3099, 3191, 3282, 2004, 2639, 2825, 2563, 3177, 2776, 3080, 2724, 2535, 233, 983, 2443, 2545, 2211, 2102, 2588, 2885, 1988, 1256, 1028, 735, 524, 462, 504, 540, 508, 427, 416, 399, 383, 398, 401, 399, 399, 422, 491, 621, 762, 869, 923, 801, 575, 399, 283, 201, 144, 103, 74, 51, 35, 23, 15, 9, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001_160525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 17, 41, 45, 49, 58, 71, 89, 102, 102, 114, 130, 150, 169, 206, 225, 225, 85, 330, 357, 377, 393, 420, 413, 416, 421, 445, 490, 544, 567, 623, 770, 828, 840, 933, 958, 1016, 980, 1347, 1927, 1982, 2107, 2156, 2167, 1884, 709, 1968, 2518, 1787, 2905, 2558, 2960, 2977, 2939, 2903, 2686, 2366, 3217, 3158, 3063, 3038, 3054, 3135, 3173, 2513, 2434, 3207, 3216, 3142, 3090, 2732, 3106, 3102, 3204, 3179, 3237, 3034, 3004, 3184, 3178, 2972, 2936, 1590, 1225, 257, 1053, 2281, 1293, 2410, 1790, 2379, 1892, 2438, 2841, 2766, 875, 895, 1030, 2905, 2674, 1486, 2329, 2233, 1641, 1857, 884, 1155, 1860, 0, 0, 67, 2150, 1919, 1689, 1074, 819, 818, 842, 661, 532, 541, 573, 625, 680, 665, 594, 629, 671, 794, 868, 839, 707, 616, 519, 359, 306, 285, 254, 204, 152, 111, 96, 80, 65, 51, 39, 28, 16, 2, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `inverter_data_graph_month`
--

CREATE TABLE `inverter_data_graph_month` (
  `id` varchar(20) NOT NULL,
  `p01` int(11) DEFAULT NULL,
  `p02` int(11) DEFAULT NULL,
  `p03` int(11) DEFAULT NULL,
  `p04` int(11) DEFAULT NULL,
  `p05` int(11) DEFAULT NULL,
  `p06` int(11) DEFAULT NULL,
  `p07` int(11) DEFAULT NULL,
  `p08` int(11) DEFAULT NULL,
  `p09` int(11) DEFAULT NULL,
  `p10` int(11) DEFAULT NULL,
  `p11` int(11) DEFAULT NULL,
  `p12` int(11) DEFAULT NULL,
  `p13` int(11) DEFAULT NULL,
  `p14` int(11) DEFAULT NULL,
  `p15` int(11) DEFAULT NULL,
  `p16` int(11) DEFAULT NULL,
  `p17` int(11) DEFAULT NULL,
  `p18` int(11) DEFAULT NULL,
  `p19` int(11) DEFAULT NULL,
  `p20` int(11) DEFAULT NULL,
  `p21` int(11) DEFAULT NULL,
  `p22` int(11) DEFAULT NULL,
  `p23` int(11) DEFAULT NULL,
  `p24` int(11) DEFAULT NULL,
  `p25` int(11) DEFAULT NULL,
  `p26` int(11) DEFAULT NULL,
  `p27` int(11) DEFAULT NULL,
  `p28` int(11) DEFAULT NULL,
  `p29` int(11) DEFAULT NULL,
  `p30` int(11) DEFAULT NULL,
  `p31` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `inverter_data_graph_month`
--

INSERT INTO `inverter_data_graph_month` (`id`, `p01`, `p02`, `p03`, `p04`, `p05`, `p06`, `p07`, `p08`, `p09`, `p10`, `p11`, `p12`, `p13`, `p14`, `p15`, `p16`, `p17`, `p18`, `p19`, `p20`, `p21`, `p22`, `p23`, `p24`, `p25`, `p26`, `p27`, `p28`, `p29`, `p30`, `p31`) VALUES
('0_0525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 18, 2, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001_0525', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 14, 12, 0, 16, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `inverter_data_graph_total`
--

CREATE TABLE `inverter_data_graph_total` (
  `id` varchar(20) NOT NULL,
  `p25` int(11) DEFAULT NULL,
  `p26` int(11) DEFAULT NULL,
  `p27` int(11) DEFAULT NULL,
  `p28` int(11) DEFAULT NULL,
  `p29` int(11) DEFAULT NULL,
  `p30` int(11) DEFAULT NULL,
  `p31` int(11) DEFAULT NULL,
  `p32` int(11) DEFAULT NULL,
  `p33` int(11) DEFAULT NULL,
  `p34` int(11) DEFAULT NULL,
  `p35` int(11) DEFAULT NULL,
  `p36` int(11) DEFAULT NULL,
  `p37` int(11) DEFAULT NULL,
  `p38` int(11) DEFAULT NULL,
  `p39` int(11) DEFAULT NULL,
  `p40` int(11) DEFAULT NULL,
  `p41` int(11) DEFAULT NULL,
  `p42` int(11) DEFAULT NULL,
  `p43` int(11) DEFAULT NULL,
  `p44` int(11) DEFAULT NULL,
  `p45` int(11) DEFAULT NULL,
  `p46` int(11) DEFAULT NULL,
  `p47` int(11) DEFAULT NULL,
  `p48` int(11) DEFAULT NULL,
  `p49` int(11) DEFAULT NULL,
  `p50` int(11) DEFAULT NULL,
  `p51` int(11) DEFAULT NULL,
  `p52` int(11) DEFAULT NULL,
  `p53` int(11) DEFAULT NULL,
  `p54` int(11) DEFAULT NULL,
  `p55` int(11) DEFAULT NULL,
  `p56` int(11) DEFAULT NULL,
  `p57` int(11) DEFAULT NULL,
  `p58` int(11) DEFAULT NULL,
  `p59` int(11) DEFAULT NULL,
  `p60` int(11) DEFAULT NULL,
  `p61` int(11) DEFAULT NULL,
  `p62` int(11) DEFAULT NULL,
  `p63` int(11) DEFAULT NULL,
  `p64` int(11) DEFAULT NULL,
  `p65` int(11) DEFAULT NULL,
  `p66` int(11) DEFAULT NULL,
  `p67` int(11) DEFAULT NULL,
  `p68` int(11) DEFAULT NULL,
  `p69` int(11) DEFAULT NULL,
  `p70` int(11) DEFAULT NULL,
  `p71` int(11) DEFAULT NULL,
  `p72` int(11) DEFAULT NULL,
  `p73` int(11) DEFAULT NULL,
  `p74` int(11) DEFAULT NULL,
  `p75` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `inverter_data_graph_total`
--

INSERT INTO `inverter_data_graph_total` (`id`, `p25`, `p26`, `p27`, `p28`, `p29`, `p30`, `p31`, `p32`, `p33`, `p34`, `p35`, `p36`, `p37`, `p38`, `p39`, `p40`, `p41`, `p42`, `p43`, `p44`, `p45`, `p46`, `p47`, `p48`, `p49`, `p50`, `p51`, `p52`, `p53`, `p54`, `p55`, `p56`, `p57`, `p58`, `p59`, `p60`, `p61`, `p62`, `p63`, `p64`, `p65`, `p66`, `p67`, `p68`, `p69`, `p70`, `p71`, `p72`, `p73`, `p74`, `p75`) VALUES
('0', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001', 32, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `inverter_data_graph_year`
--

CREATE TABLE `inverter_data_graph_year` (
  `id` varchar(20) NOT NULL,
  `p01` int(11) DEFAULT NULL,
  `p02` int(11) DEFAULT NULL,
  `p03` int(11) DEFAULT NULL,
  `p04` int(11) DEFAULT NULL,
  `p05` int(11) DEFAULT NULL,
  `p06` int(11) DEFAULT NULL,
  `p07` int(11) DEFAULT NULL,
  `p08` int(11) DEFAULT NULL,
  `p09` int(11) DEFAULT NULL,
  `p10` int(11) DEFAULT NULL,
  `p11` int(11) DEFAULT NULL,
  `p12` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `inverter_data_graph_year`
--

INSERT INTO `inverter_data_graph_year` (`id`, `p01`, `p02`, `p03`, `p04`, `p05`, `p06`, `p07`, `p08`, `p09`, `p10`, `p11`, `p12`) VALUES
('0_25', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('INV001_25', 0, 0, 0, 0, 32, 0, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(15) NOT NULL,
  `password` varchar(50) NOT NULL,
  `serial` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `serial`) VALUES
(1, '9495428095', 'mathew', 'INV001'),
(3, '1234567890', 'admin123', 'SN555');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer_data`
--
ALTER TABLE `customer_data`
  ADD PRIMARY KEY (`Serial`);

--
-- Indexes for table `dealer_data`
--
ALTER TABLE `dealer_data`
  ADD PRIMARY KEY (`dealer_code`);

--
-- Indexes for table `inverter_data`
--
ALTER TABLE `inverter_data`
  ADD PRIMARY KEY (`serial`);

--
-- Indexes for table `inverter_data_graph_day`
--
ALTER TABLE `inverter_data_graph_day`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inverter_data_graph_month`
--
ALTER TABLE `inverter_data_graph_month`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inverter_data_graph_total`
--
ALTER TABLE `inverter_data_graph_total`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inverter_data_graph_year`
--
ALTER TABLE `inverter_data_graph_year`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
