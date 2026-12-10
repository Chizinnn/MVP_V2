-- ECAR MVP Database Dump (ecar_mvp)
-- Generated for easy import via phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS `ecar_mvp` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ecar_mvp`;
-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: ecar_mvp
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ref` varchar(32) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `user_email` varchar(255) NOT NULL DEFAULT '',
  `car_id` varchar(64) NOT NULL DEFAULT '',
  `type` varchar(100) NOT NULL DEFAULT '',
  `service_title` varchar(255) NOT NULL DEFAULT '',
  `pickup` varchar(255) NOT NULL DEFAULT '',
  `dropoff` varchar(255) NOT NULL DEFAULT '',
  `pickup_at` varchar(32) NOT NULL DEFAULT '',
  `return_at` varchar(32) NOT NULL DEFAULT '',
  `schedule` varchar(255) NOT NULL DEFAULT '',
  `duration_label` varchar(100) NOT NULL DEFAULT '',
  `vehicle_type` varchar(255) NOT NULL DEFAULT '',
  `driver_name` varchar(255) NOT NULL DEFAULT '',
  `driver_vehicle` varchar(255) NOT NULL DEFAULT '',
  `payment_method` varchar(100) NOT NULL DEFAULT '',
  `total_payable` decimal(10,2) NOT NULL DEFAULT 0.00,
  `addons_json` text DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'CONFIRMED',
  `status_label` varchar(255) NOT NULL DEFAULT '',
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ref` (`ref`),
  KEY `idx_car_status` (`car_id`,`status`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (20,'PHC-1FEE8',1,'demo@ecar.co.uk','bmw-5-series','Self-Drive Car Rental','Self-Drive Rental (BMW 5 Series M-Sport)','221B Baker Street, London','221B Baker Street, London','2026-11-26 13:00','2026-11-27 10:00','26/11/2026 13:00 → 27/11/2026 10:00','21 Hours Rental (21h)','BMW 5 Series M-Sport','Oliver Bennett (DVLA Verified)','BMW 5 Series M-Sport (LD26 ECV)','PayPal •••• 9012',48.96,NULL,'CONFIRMED','Confirmed & Allocated',NULL,'2026-11-26 12:01:44');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cars`
--

DROP TABLE IF EXISTS `cars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cars` (
  `id` varchar(64) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(32) NOT NULL,
  `class_code` varchar(32) NOT NULL,
  `class_badge` varchar(64) DEFAULT '',
  `service_type` enum('self_drive','chauffeur','both') NOT NULL DEFAULT 'both',
  `seats` int(11) NOT NULL DEFAULT 4,
  `boot_litres` int(11) NOT NULL DEFAULT 500,
  `fuel_type` varchar(64) NOT NULL DEFAULT 'Hybrid / Petrol',
  `transmission` varchar(32) NOT NULL DEFAULT 'Automatic',
  `registration_plate` varchar(20) NOT NULL DEFAULT '',
  `colour` varchar(32) NOT NULL DEFAULT 'Obsidian Black',
  `gross_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `chauffeur_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `amenities` text DEFAULT NULL,
  `image_url` varchar(500) NOT NULL DEFAULT '',
  `tags` varchar(255) DEFAULT '',
  `status` enum('Available','Maintenance','Deactivated') NOT NULL DEFAULT 'Available',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_service_status` (`service_type`,`status`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cars`
--

LOCK TABLES `cars` WRITE;
/*!40000 ALTER TABLE `cars` DISABLE KEYS */;
INSERT INTO `cars` VALUES ('audi-a4-sline','Audi A4 S-Line Black Edition','saloon','Class A','City Executive','self_drive',4,460,'Petrol','Automatic','LC73 A4S','Daytona Grey',41.00,56.00,'Crisp virtual cockpit, sporty handling, and compact dimensions for Central London.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?q=80&w=800&auto=format&fit=crop','audi,a4,saloon,sedan,city,4 seats','Available','2026-11-26 12:15:02'),('audi-a6-avant','Audi A6 Avant Estate','estate','Class B','Luxury Estate','both',4,565,'Mild Hybrid','Automatic','LC24 AUD','Mythos Black',56.00,71.00,'Quattro all-wheel drive stability paired with executive estate luggage space.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1542362567-b07e54358753?q=80&w=800&auto=format&fit=crop','audi,a6,avant,estate,wagon,luxury,4 seats','Available','2026-11-26 12:15:02'),('bmw-3-touring','BMW 3 Series Touring','estate','Class B','Sport Estate','self_drive',4,500,'Petrol / Hybrid','Automatic','LD73 B3T','Alpine White',52.00,67.00,'Split-opening tailgate and agile touring dynamics for weekend countryside escapes.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1556189250-72ba954cfc2b?q=80&w=800&auto=format&fit=crop','bmw,3 series,touring,estate,wagon,4 seats','Available','2026-11-26 12:15:02'),('bmw-5-series','BMW 5 Series M-Sport','saloon','Class A','Executive Chauffeur','both',4,530,'Mild Hybrid','Automatic','LD24 BMW','Carbon Black',48.00,63.00,'Dynamic executive saloon with Dakota leather upholstery and ambient cabin lighting.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1555215695-3004980ad54e?q=80&w=800&auto=format&fit=crop','bmw,5 series,saloon,sedan,luxury,4 seats,m sport','Available','2026-11-26 12:15:02'),('bmw-7-series','BMW 7 Series Excellence','vip','Class VIP','Executive Lounge','chauffeur',3,540,'Mild Hybrid','Automatic','LN24 B7S','Black Sapphire',88.00,88.00,'Theatre screen rear cabin, cashmere wool trim, and whisper-quiet air suspension.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=800&auto=format&fit=crop','vip,bmw,7 series,first class,luxury','Available','2026-11-26 12:15:02'),('bmw-i5-edrive','BMW i5 eDrive40 M-Sport','ev','Class E','Executive EV','both',4,490,'100% Electric','Automatic','EV24 BI5','Sapphire Black',55.00,70.00,'All-electric executive saloon combining M-Sport poise with zero tailpipe emissions.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1555215695-3004980ad54e?q=80&w=800&auto=format&fit=crop','bmw,i5,electric,ev,luxury,4 seats','Available','2026-11-26 12:15:02'),('ford-tourneo','Ford Tourneo Custom Executive','mpv','Class C','8-Seater Max Group','both',8,1200,'Diesel','Automatic','LD73 FRD','Magnetic Grey',62.00,77.00,'Spacious 8-seat cabin with massive luggage compartment. Perfect for tours and large families.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?q=80&w=800&auto=format&fit=crop','mpv,8-seater,8 seats,van,ford,tourneo,large group','Available','2026-11-26 12:15:02'),('hyundai-staria','Hyundai Staria Lounge 7-Seater','mpv','Class C','Panoramic MPV','both',7,831,'Hybrid','Automatic','LA24 STR','Abyss Black',60.00,75.00,'Futuristic panoramic cabin with relaxation captain chairs and dual sliding doors.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?q=80&w=800&auto=format&fit=crop','hyundai,staria,mpv,7-seater,7 seats,van,group','Available','2026-11-26 12:15:02'),('kia-ev6','Kia EV6 GT-Line AWD','ev','Class E','Next-Gen EV','self_drive',4,490,'100% Electric','Automatic','EV73 KIA','Runway Red',46.00,61.00,'Futuristic styling, rapid heating, ultra-smooth ride and panoramic glass roof.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1617788138017-80ad40651399?q=80&w=800&auto=format&fit=crop','kia,ev6,electric,ev,awd,clean,4 seats','Available','2026-11-26 12:15:02'),('lexus-es-300h','Lexus ES 300h Takumi','saloon','Class A','Self-Charging Hybrid','both',4,454,'Self-Charging Hybrid','Automatic','LD24 LEX','Sonic Titanium',46.00,61.00,'Mark Levinson audio, smooth hybrid drive, and Japanese executive craftsmanship.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?q=80&w=800&auto=format&fit=crop','lexus,es300h,hybrid,saloon,sedan,4 seats','Available','2026-11-26 12:15:02'),('mercedes-c-estate','Mercedes-Benz C-Class Estate','estate','Class B','Refined Cargo','both',4,490,'Mild Hybrid','Automatic','LN73 CES','Selenite Grey',54.00,69.00,'Burmester surround sound, power tailgate, and effortless motorway cruising.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1618843479313-40f8afb4b4d8?q=80&w=800&auto=format&fit=crop','mercedes,c class,c-class,estate,wagon,4 seats','Available','2026-11-26 12:15:02'),('mercedes-e-class','Mercedes-Benz E-Class','saloon','Class A','Premium Business','chauffeur',4,540,'Mild Hybrid','Automatic','LN24 ECH','Obsidian Black',52.00,52.00,'The gold standard of executive private hire. Exceptional ride refinement and rear climate control.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1580273916550-e323be2ae537?q=80&w=800&auto=format&fit=crop','mercedes,e class,e-class,benz,saloon,sedan,4 seats','Available','2026-11-26 12:15:02'),('mercedes-eqv','Mercedes-Benz EQV Electric MPV','ev','Class E/C','7-Seater Electric MPV','chauffeur',7,1030,'100% Electric','Automatic','EV24 EQV','Obsidian Black',72.00,72.00,'100% electric 7-seater luxury chauffeur van. Zero emissions for green travel.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1552519507-da3b142c6e3d?q=80&w=800&auto=format&fit=crop','mercedes,eqv,electric,ev,mpv,7-seater,7 seats,luxury van','Available','2026-11-26 12:15:02'),('mercedes-s-class','Mercedes-Benz S-Class VIP Chauffeur','vip','Class VIP','First Class VIP','chauffeur',3,550,'Mild Hybrid','Automatic','LN24 VIP','Obsidian Black',85.00,85.00,'Flagship presidential chauffeur luxury. Nappa reclining massage seats, onboard Evian water.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1511919884226-fd3cad34687c?q=80&w=800&auto=format&fit=crop','vip,mercedes,s class,s-class,first class,presidential,luxury','Available','2026-11-26 12:15:02'),('mercedes-v-class','Mercedes-Benz V-Class','mpv','Class C','7-Seater Group','chauffeur',7,1030,'Diesel','Automatic','LN24 VCL','Obsidian Black',65.00,65.00,'Conference leather seating, privacy tints, dual-zone AC for groups up to 7 passengers.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?q=80&w=800&auto=format&fit=crop','mpv,7-seater,7 seats,van,minivan,mercedes,v-class,v class,group','Available','2026-11-26 12:15:02'),('polestar-2','Polestar 2 Long Range','ev','Class E','Scandinavian EV','self_drive',4,405,'100% Electric','Automatic','EV73 PLS','Magnesium',43.00,58.00,'Minimalist vegan interior, Google built-in navigation, and 340-mile WLTP range.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1593941707882-a5bba14938c7?q=80&w=800&auto=format&fit=crop','polestar,electric,ev,zero emission,4 seats','Available','2026-11-26 12:15:02'),('range-rover-autobiography','Range Rover Autobiography LWB','vip','Class VIP','Flagship SUV','chauffeur',4,725,'Plug-in Hybrid','Automatic','LN24 RRA','Santorini Black',95.00,95.00,'Commanding British luxury SUV with semi-aniline leather and deployable tables.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1606016159991-dfe4f2746ad5?q=80&w=800&auto=format&fit=crop','vip,range rover,suv,luxury,first class','Available','2026-11-26 12:15:02'),('skoda-superb','Skoda Superb Executive','saloon','Class A','Extra Legroom','self_drive',4,625,'Petrol','Automatic','LN73 SUP','Graphite Grey',42.00,57.00,'Unmatched rear executive legroom and deep luggage boot space for business journeys.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1550355291-bbee04a92027?q=80&w=800&auto=format&fit=crop','skoda,superb,saloon,sedan,executive,4 seats,legroom','Available','2026-11-26 12:15:02'),('tesla-model-3','Tesla Model 3 Highland','ev','Class E','Acoustic Glass EV','self_drive',4,594,'100% Electric','Automatic','EV24 TM3','Pearl White',44.00,59.00,'Upgraded acoustic soundproofing, rear passenger control screen, zero emissions.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1536700503339-1e4b06520771?q=80&w=800&auto=format&fit=crop','tesla,model 3,electric,ev,highland,4 seats','Available','2026-11-26 12:15:02'),('tesla-model-y','Tesla Model Y Long Range','ev','Class E','100% Eco Electric','both',4,854,'100% Electric','Automatic','EV24 TMY','Midnight Silver',45.00,60.00,'Zero-emission SUV crossover, whisper-quiet acceleration, exempt from ULEZ and clean-air charges.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1560958089-b8a1929cea89?q=80&w=800&auto=format&fit=crop','tesla,model y,electric,ev,clean,zero emission,4 seats','Available','2026-11-26 12:15:02'),('toyota-camry','Toyota Camry Hybrid','saloon','Class A','Most Popular','self_drive',4,524,'Hybrid','Automatic','LD24 CAM','Pearl White',40.00,55.00,'Smooth hybrid powertrain, whisper-quiet cabin, ideal for Heathrow/Gatwick airport commutes.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1617814076367-b759c7d7e738?q=80&w=800&auto=format&fit=crop','hybrid,saloon,sedan,toyota,camry,airport,4 seats,cheap','Available','2026-11-26 12:15:02'),('volvo-v90','Volvo V90 Cross Country','estate','Class B','Max Safety','self_drive',4,560,'Plug-in Hybrid','Automatic','LP73 VLV','Denim Blue',58.00,73.00,'World-renowned Volvo safety architecture, orthopaedic heated seats, and immense boot.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=800&auto=format&fit=crop','volvo,v90,estate,wagon,safe,family,4 seats','Available','2026-11-26 12:15:02'),('vw-multivan','Volkswagen Multivan T7','mpv','Class C','7-Seater Family','both',7,763,'Plug-in Hybrid','Automatic','LA24 MVN','Deep Black',64.00,79.00,'Versatile panoramic glass roof, modular seats, USB-C ports at every seat.','TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water','https://images.unsplash.com/photo-1549399542-7e3f8b79c341?q=80&w=800&auto=format&fit=crop','mpv,7-seater,7 seats,volkswagen,vw,multivan,t7,group','Available','2026-11-26 12:15:02'),('vw-passat-estate','Volkswagen Passat Estate','estate','Class B','Deep Boot','self_drive',4,650,'Diesel / Hybrid','Automatic','LA73 PAS','Reflex Silver',50.00,65.00,'Expansive luggage load area for family flight arrivals and oversized international bags.','Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt','https://images.unsplash.com/photo-1679621132551-e4ba803800b7?q=80&w=800&auto=format&fit=crop','estate,station wagon,wagon,volkswagen,vw,passat,4 seats,luggage','Available','2026-11-26 12:15:02');
/*!40000 ALTER TABLE `cars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `drivers`
--

DROP TABLE IF EXISTS `drivers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `drivers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `car_id` varchar(64) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL DEFAULT '',
  `tfl_badge_no` varchar(50) NOT NULL DEFAULT '',
  `tfl_expiry` date DEFAULT NULL,
  `experience_years` int(11) NOT NULL DEFAULT 5,
  `languages` varchar(128) NOT NULL DEFAULT 'English',
  `rating` decimal(3,2) NOT NULL DEFAULT 4.90,
  `bio` varchar(255) DEFAULT '',
  `status` enum('Available','En-route','Busy','Off-duty','Suspended') NOT NULL DEFAULT 'Available',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `car_id` (`car_id`),
  CONSTRAINT `fk_drivers_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `drivers`
--

LOCK TABLES `drivers` WRITE;
/*!40000 ALTER TABLE `drivers` DISABLE KEYS */;
INSERT INTO `drivers` VALUES (1,'mercedes-s-class','Arthur Pendelton','+44 7700 901001','TFL-PHV-88412','2028-09-30',12,'English, French',4.98,'Senior VIP chauffeur specialising in Heathrow Private Jet & Mayfair transfers.','Available','2026-11-26 12:15:02'),(2,'bmw-7-series','Marcus Vance','+44 7700 901002','TFL-PHV-88419','2028-06-15',10,'English, German',4.96,'Executive diplomatic chauffeur with advanced defensive driving certification.','Available','2026-11-26 12:15:02'),(3,'range-rover-autobiography','Sebastian Thorne','+44 7700 901003','TFL-PHV-88425','2028-11-20',11,'English',4.97,'Flagship SUV specialist for long-distance estates, Ascot, and Cotswolds hires.','Available','2026-11-26 12:15:02'),(4,'mercedes-e-class','James Whitaker','+44 7700 901004','TFL-PHV-88431','2028-04-12',8,'English',4.92,'Corporate Canary Wharf & City of London business transfer specialist.','Available','2026-11-26 12:15:02'),(5,'mercedes-v-class','Daniel Okafor','+44 7700 901005','TFL-PHV-88440','2028-08-01',9,'English',4.94,'Group & family airport Meet & Greet specialist with luggage assistance.','Available','2026-11-26 12:15:02'),(6,'mercedes-eqv','Noah Lindqvist','+44 7700 901006','TFL-PHV-88452','2028-10-18',7,'English, Swedish',4.91,'Zero-emission electric MPV chauffeur for Central London corporate groups.','Available','2026-11-26 12:15:02'),(7,'bmw-5-series','Harrison Cole','+44 7700 901007','TFL-PHV-88463','2028-03-22',6,'English',4.89,'Punctual executive saloon chauffeur for West End hotels and stations.','Available','2026-11-26 12:15:02'),(8,'audi-a6-avant','Thomas Gallagher','+44 7700 901008','TFL-PHV-88470','2028-07-11',7,'English',4.88,'Estate transfer specialist for international arrivals with heavy luggage.','Available','2026-11-26 12:15:02'),(9,'ford-tourneo','Callum Reid','+44 7700 901009','TFL-PHV-88481','2028-05-05',8,'English',4.87,'8-seater tour and large-group airport transfer chauffeur.','Available','2026-11-26 12:15:02'),(10,'vw-multivan','Ethan Brooks','+44 7700 901010','TFL-PHV-88492','2028-12-01',6,'English, Spanish',4.90,'Family-friendly MPV chauffeur with child seat fitting expertise.','Available','2026-11-26 12:15:02'),(11,'tesla-model-y','Lucas Sterling','+44 7700 901011','TFL-PHV-88504','2028-09-14',5,'English',4.91,'Eco-fleet EV specialist for ULEZ Central London & Gatwick transfers.','Available','2026-11-26 12:15:02'),(12,'lexus-es-300h','Kenji Takahashi','+44 7700 901012','TFL-PHV-88515','2028-11-08',9,'English, Japanese',4.95,'Quiet hybrid executive chauffeur praised for smooth City commutes.','Available','2026-11-26 12:15:02'),(13,'mercedes-c-estate','Oliver Grant','+44 7700 901013','TFL-PHV-88522','2028-02-28',6,'English',4.86,'Reliable estate chauffeur for hotel-to-airport luggage transfers.','Available','2026-11-26 12:15:03'),(14,'hyundai-staria','Samuel Hughes','+44 7700 901014','TFL-PHV-88539','2028-06-30',7,'English, Welsh',4.89,'Panoramic 7-seater lounge chauffeur for London sightseeing & daily hire.','Available','2026-11-26 12:15:03'),(15,'bmw-i5-edrive','Alexander Bennett','+44 7700 901015','TFL-PHV-88547','2028-10-05',8,'English, French',4.93,'All-electric executive chauffeur for VIP daily hire and corporate roadshows.','Available','2026-11-26 12:15:03');
/*!40000 ALTER TABLE `drivers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `locations`
--

DROP TABLE IF EXISTS `locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(255) NOT NULL,
  `keywords` varchar(255) NOT NULL DEFAULT '',
  `is_supported` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `locations`
--

LOCK TABLES `locations` WRITE;
/*!40000 ALTER TABLE `locations` DISABLE KEYS */;
INSERT INTO `locations` VALUES (1,'Heathrow Airport (LHR)','heathrow,lhr,airport,tw6,terminal 2,terminal 3,terminal 4,terminal 5',1),(2,'Gatwick Airport (LGW)','gatwick,lgw,airport,rh6,north terminal,south terminal',1),(3,'London City Airport (LCY)','city airport,lcy,e16,royal docks',1),(4,'Stansted Airport (STN)','stansted,stn,airport,cm24',1),(5,'Luton Airport (LTN)','luton,ltn,airport,lu2',1),(6,'London King\'s Cross Station','kings cross,king\'s cross,st pancras,n1c,station',1),(7,'London Victoria Station','victoria,victoria station,sw1v,station',1),(8,'The Savoy, Strand, London','savoy,the savoy,strand,wc2r,charing cross,hotel',1),(9,'The Ritz London, Piccadilly','ritz,the ritz,piccadilly,w1j,mayfair,hotel',1),(10,'Claridge\'s, Mayfair, London','claridges,claridge\'s,mayfair,brook street,w1k,hotel',1),(11,'Canary Wharf, London','canary wharf,e14,docklands',1),(12,'Oxford Street, London','oxford street,w1c,w1d,west end,central london',1),(13,'10 Downing Street, Westminster, London','downing street,westminster,sw1a,central london',1),(14,'221B Baker Street, London','baker street,nw1,marylebone',1),(15,'Manchester Piccadilly Station','manchester,piccadilly,m1',0),(16,'Birmingham New Street Station','birmingham,new street,b2',0),(17,'Edinburgh Waverley Station','edinburgh,waverley,eh1',0),(18,'St Pancras International Station','st pancras,eurostar,n1c,kings cross,station',1),(19,'London Euston Station','euston,euston station,nw1,station',1),(20,'London Paddington Station','paddington,paddington station,w2,heathrow express,station',1),(21,'London Waterloo Station','waterloo,waterloo station,se1,station',1),(22,'London Liverpool Street Station','liverpool street,ec2m,station,city',1),(23,'London Bridge Station','london bridge,se1,shard,station',1),(24,'London Marylebone Station','marylebone,nw1,station',1),(25,'Charing Cross Station','charing cross,wc2n,strand,station',1),(26,'The Langham, Portland Place, London','langham,the langham,portland place,w1b,regent street,hotel',1),(27,'Shangri-La The Shard, London','shangri-la,the shard,shard,london bridge,se1,hotel',1),(28,'Rosewood London, High Holborn','rosewood,high holborn,holborn,wc1v,hotel',1),(29,'Four Seasons Hotel London at Tower Bridge','four seasons,tower bridge,ec3n,city,hotel',1),(30,'Buckingham Palace, Westminster, London','buckingham palace,sw1a,westminster,the mall',1),(31,'Tower of London, EC3N','tower of london,tower hill,ec3n,city',1),(32,'Trafalgar Square, London','trafalgar square,wc2n,central london',1),(33,'Piccadilly Circus, London','piccadilly circus,w1j,soho,west end',1),(34,'Covent Garden, London','covent garden,wc2e,west end',1),(35,'Soho, London','soho,w1f,west end,central london',1),(36,'Harrods, Knightsbridge, London','harrods,knightsbridge,sw1x,brompton',1),(37,'South Kensington, London','south kensington,kensington,sw7',1),(38,'Greenwich, London','greenwich,se10,cutty sark',1),(39,'Stratford, London','stratford,olympic park,e20,westfield',1),(40,'Wimbledon, London','wimbledon,sw19',1),(41,'Camden Town, London','camden,camden town,nw1',1),(42,'Liverpool Lime Street Station','liverpool,lime street,l1',0),(43,'Leeds Railway Station','leeds,ls1',0),(44,'Bristol Temple Meads Station','bristol,temple meads,bs1',0);
/*!40000 ALTER TABLE `locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT '',
  `address` varchar(255) DEFAULT '',
  `dob` varchar(32) DEFAULT '',
  `postcode` varchar(32) DEFAULT '',
  `card_number` varchar(64) DEFAULT '',
  `card_expiry` varchar(16) DEFAULT '',
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `activation_token` varchar(128) DEFAULT '',
  `reset_token` varchar(128) DEFAULT '',
  `reset_expires_at` varchar(64) DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Oliver Bennett','demo@ecar.co.uk','+44 7700 900123','221B Baker Street, London','1995-05-15','NW1 6XE','4242','12/28','customer','$2y$10$7miSiOXUW4otffbL2rmRBOR3SP6i83MtXhFlnh8d2cMDgrnMpDpHy',1,'','','','2026-11-25 01:02:11'),(2,'Sophia Clarke','fail@ecar.co.uk','+44 7700 900456','10 Downing Street, Westminster, London','1992-08-20','','0002','01/27','customer','$2y$10$7miSiOXUW4otffbL2rmRBOR3SP6i83MtXhFlnh8d2cMDgrnMpDpHy',1,'','','','2026-11-25 16:06:53'),(3,'Liam Carter','staff@ecar.co.uk','020 7946 0990','ECAR Call Centre, Canary Wharf, London','1990-01-10','','','','staff','$2y$10$7miSiOXUW4otffbL2rmRBOR3SP6i83MtXhFlnh8d2cMDgrnMpDpHy',1,'','','','2026-11-25 17:23:36'),(4,'Leo Morgan','under17@ecar.co.uk','+44 7700 900789','42 Oxford Street, London','2012-06-15','W1D 1AN','4242','12/28','customer','$2y$10$7miSiOXUW4otffbL2rmRBOR3SP6i83MtXhFlnh8d2cMDgrnMpDpHy',1,'','','','2026-12-10 09:35:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'ecar_mvp'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 12:16:41
