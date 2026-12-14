-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 14, 2026 at 07:58 PM
-- Server version: 11.4.13-MariaDB-cll-lve
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tetramns_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `ledger_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `account_name` varchar(255) DEFAULT NULL,
  `account_number` varchar(255) DEFAULT NULL,
  `branch` varchar(255) DEFAULT NULL,
  `routing` varchar(255) DEFAULT NULL,
  `opening_balance` decimal(20,2) DEFAULT NULL,
  `main_balance` decimal(20,2) NOT NULL DEFAULT 0.00,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--



-- --------------------------------------------------------

--
-- Table structure for table `account_transfers`
--

CREATE TABLE `account_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(20) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) NOT NULL,
  `from_payment_method_id` int(10) UNSIGNED NOT NULL,
  `from_account_id` int(10) UNSIGNED NOT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Settled','Inactive','Deleted') NOT NULL DEFAULT 'Settled',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `account_transfers`
--



-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(40) DEFAULT NULL,
  `email` varchar(40) DEFAULT NULL,
  `username` varchar(40) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `theme_color` varchar(16) DEFAULT NULL,
  `theme_mode` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--



-- --------------------------------------------------------

--
-- Table structure for table `admin_notifications`
--

CREATE TABLE `admin_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `title` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `click_url` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_notifications`
--



-- --------------------------------------------------------

--
-- Table structure for table `admin_password_resets`
--

CREATE TABLE `admin_password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(40) DEFAULT NULL,
  `token` varchar(40) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `arrear_salaries`
--

CREATE TABLE `arrear_salaries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `month_id` bigint(20) UNSIGNED DEFAULT NULL,
  `year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `arrear_month_id` bigint(20) UNSIGNED DEFAULT NULL,
  `arrear_year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `price` decimal(20,2) DEFAULT NULL,
  `ledger_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `funded_by_capital` tinyint(1) NOT NULL DEFAULT 0,
  `depreciation_method` enum('None','Straight Line','Reducing Balance') NOT NULL DEFAULT 'None',
  `rate` decimal(8,2) NOT NULL DEFAULT 0.00,
  `useful_life` int(10) UNSIGNED DEFAULT NULL,
  `salvage_value` decimal(20,2) NOT NULL DEFAULT 0.00,
  `accumulated_depreciation` decimal(20,2) NOT NULL DEFAULT 0.00,
  `depreciated_to` date DEFAULT NULL,
  `disposed_at` date DEFAULT NULL,
  `disposal_amount` decimal(20,2) DEFAULT NULL,
  `disposal_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `disposal_payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `image` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendances`
--

CREATE TABLE `attendances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `in_time` time DEFAULT NULL,
  `out_time` time DEFAULT NULL,
  `total_hour` varchar(255) DEFAULT NULL,
  `status` enum('Absent','Present','Holiday','Weekend','Leave','Medical_leave','Short_leave','Late') NOT NULL DEFAULT 'Absent',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `source` varchar(20) DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendances`
--



-- --------------------------------------------------------

--
-- Table structure for table `attendance_applications`
--

CREATE TABLE `attendance_applications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `leave_type_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_time` date DEFAULT NULL,
  `day` varchar(255) DEFAULT NULL,
  `approved_start_date` date DEFAULT NULL,
  `approved_end_time` date DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Deleted') NOT NULL DEFAULT 'Pending',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `admin_note` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_applications`
--



-- --------------------------------------------------------

--
-- Table structure for table `attendance_requests`
--

CREATE TABLE `attendance_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `in_time` time DEFAULT NULL,
  `out_time` time DEFAULT NULL,
  `reason` varchar(500) NOT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `admin_note` varchar(500) DEFAULT NULL,
  `approved_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `employee_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor` varchar(120) DEFAULT NULL,
  `event` varchar(20) NOT NULL,
  `model` varchar(80) NOT NULL,
  `record_id` bigint(20) UNSIGNED DEFAULT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `route` varchar(120) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--




-- --------------------------------------------------------

--
-- Table structure for table `bank_reconciliations`
--

CREATE TABLE `bank_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `statement_date` date NOT NULL,
  `statement_balance` decimal(20,2) NOT NULL DEFAULT 0.00,
  `books_balance` decimal(20,2) DEFAULT NULL,
  `unpresented` decimal(20,2) DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bank_reconciliations`
--



-- --------------------------------------------------------

--
-- Table structure for table `cash_advances`
--

CREATE TABLE `cash_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `name_bn` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cash_advances`
--



-- --------------------------------------------------------

--
-- Table structure for table `cheques`
--

CREATE TABLE `cheques` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cheque_no` varchar(60) NOT NULL,
  `cheque_date` date NOT NULL,
  `bank_name` varchar(120) DEFAULT NULL,
  `direction` enum('in','out') NOT NULL DEFAULT 'in',
  `amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `party_type` varchar(20) DEFAULT NULL,
  `party_id` bigint(20) UNSIGNED DEFAULT NULL,
  `module_id` int(10) UNSIGNED NOT NULL,
  `module_invoice_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_history_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Deposited','Cleared','Bounced','Cancelled') NOT NULL DEFAULT 'Pending',
  `deposited_at` timestamp NULL DEFAULT NULL,
  `cleared_at` timestamp NULL DEFAULT NULL,
  `bounced_at` timestamp NULL DEFAULT NULL,
  `awaiting_reversal` tinyint(1) NOT NULL DEFAULT 0,
  `note` varchar(500) DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `live` tinyint(1) GENERATED ALWAYS AS (if(`deleted_at` is null and `status` in ('Pending','Deposited'),1,NULL)) VIRTUAL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cheques`
--



-- --------------------------------------------------------

--
-- Table structure for table `conveyance_allowances`
--

CREATE TABLE `conveyance_allowances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `month_id` int(10) UNSIGNED NOT NULL,
  `year_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Unpaid','Paid','Partial') NOT NULL DEFAULT 'Unpaid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `approved_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `from_place` varchar(255) DEFAULT NULL,
  `to_place` varchar(255) DEFAULT NULL,
  `transport` varchar(60) DEFAULT NULL,
  `claimed_amount` decimal(15,2) DEFAULT NULL,
  `admin_note` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conveyance_allowances`
--



-- --------------------------------------------------------

--
-- Table structure for table `conveyance_allowance_payments`
--

CREATE TABLE `conveyance_allowance_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(20) DEFAULT NULL,
  `conveyance_allowance_id` int(10) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `month_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(10) UNSIGNED NOT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Unpaid','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `countries`
--

CREATE TABLE `countries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `countries`
--

INSERT INTO `countries` (`id`, `name`, `entry_id`, `edit_id`, `edit_at`, `deleted_id`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Bangladesh', 1, 1, '2024-10-23 05:21:33', NULL, 'Active', NULL, '2024-10-23 05:21:09', '2024-10-23 05:21:33'),
(2, 'SPAIN', 5, NULL, NULL, NULL, 'Active', NULL, '2025-03-02 19:10:52', '2025-03-02 19:10:52'),
(3, 'CHINA', 5, NULL, NULL, NULL, 'Active', NULL, '2025-03-02 19:12:10', '2025-03-02 19:12:10'),
(4, 'Taiwan', 5, NULL, NULL, NULL, 'Active', NULL, '2025-05-05 14:33:24', '2025-05-05 14:33:24'),
(5, 'ROMANIA', 5, NULL, NULL, NULL, 'Active', NULL, '2025-08-26 20:52:31', '2025-08-26 20:52:31'),
(6, 'Turkey', 1, NULL, NULL, NULL, 'Active', NULL, '2025-09-08 17:36:56', '2025-09-08 17:36:56'),
(7, 'ITALY', 5, NULL, NULL, NULL, 'Active', NULL, '2025-11-13 18:27:20', '2025-11-13 18:27:20');

-- --------------------------------------------------------

--
-- Table structure for table `customer_advances`
--

CREATE TABLE `customer_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `tnx_no` varchar(20) DEFAULT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `used_amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Paid') NOT NULL DEFAULT 'Active',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_advances`
--



-- --------------------------------------------------------

--
-- Table structure for table `customer_due_payments`
--

CREATE TABLE `customer_due_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `less_amount` decimal(20,2) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Unpaid','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_due_payments`
--



-- --------------------------------------------------------

--
-- Table structure for table `customer_loans`
--

CREATE TABLE `customer_loans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `interest` decimal(20,2) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `monthly_settlement` decimal(20,2) DEFAULT NULL,
  `start_month_id` int(10) UNSIGNED DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` int(10) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_loan_payments`
--

CREATE TABLE `customer_loan_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `customer_loan_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_reports`
--

CREATE TABLE `daily_reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_balance` decimal(20,2) DEFAULT NULL,
  `order` decimal(20,2) DEFAULT NULL,
  `order_payment` decimal(20,2) DEFAULT NULL,
  `order_return` decimal(20,2) DEFAULT NULL,
  `order_return_payment` decimal(20,2) DEFAULT NULL,
  `purchase` decimal(20,2) DEFAULT NULL,
  `purchase_payment` decimal(20,2) DEFAULT NULL,
  `purchase_return` decimal(20,2) DEFAULT NULL,
  `purchase_return_payment` decimal(20,2) DEFAULT NULL,
  `salary_payment` decimal(20,2) DEFAULT NULL,
  `loan` decimal(20,2) DEFAULT NULL,
  `salary_advance` decimal(20,2) DEFAULT NULL,
  `expense` decimal(20,2) DEFAULT NULL,
  `expense_payment` decimal(20,2) DEFAULT NULL,
  `service_amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `name_bn` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `title_bn` varchar(255) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `description_bn` longtext DEFAULT NULL,
  `full_description` longtext DEFAULT NULL,
  `full_description_bn` longtext DEFAULT NULL,
  `position` int(11) NOT NULL DEFAULT 1,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `name_bn`, `title`, `title_bn`, `description`, `description_bn`, `full_description`, `full_description_bn`, `position`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 'All Department', 'সকল বিভাগ', 'সকল বিভাগ', 'সকল বিভাগ', NULL, NULL, NULL, NULL, 1, NULL, 'Inactive', '2023-09-25 16:54:44', '2023-09-25 16:56:32');

-- --------------------------------------------------------

--
-- Table structure for table `deposits`
--

CREATE TABLE `deposits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(20) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `deposits`
--



-- --------------------------------------------------------

--
-- Table structure for table `deposit_cash_advances`
--

CREATE TABLE `deposit_cash_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `cash_advance_id` int(10) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `type` enum('Old','Regular') NOT NULL DEFAULT 'Regular',
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Inactive','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `depreciation_runs`
--

CREATE TABLE `depreciation_runs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `asset_id` bigint(20) UNSIGNED NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `amount` decimal(20,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dinos`
--

CREATE TABLE `dinos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `one_qty` double DEFAULT NULL,
  `one_amount` decimal(20,2) DEFAULT NULL,
  `two_qty` double DEFAULT NULL,
  `two_amount` decimal(20,2) DEFAULT NULL,
  `five_qty` double DEFAULT NULL,
  `five_amount` decimal(20,2) DEFAULT NULL,
  `ten_qty` double DEFAULT NULL,
  `ten_amount` decimal(20,2) DEFAULT NULL,
  `twenty_qty` double DEFAULT NULL,
  `twenty_amount` decimal(20,2) DEFAULT NULL,
  `fifty_qty` double DEFAULT NULL,
  `fifty_amount` decimal(20,2) DEFAULT NULL,
  `hundred_qty` double DEFAULT NULL,
  `hundred_amount` decimal(20,2) DEFAULT NULL,
  `two_hundred_qty` double DEFAULT NULL,
  `two_hundred_amount` decimal(20,2) DEFAULT NULL,
  `five_hundred_qty` double DEFAULT NULL,
  `five_hundred_amount` decimal(20,2) DEFAULT NULL,
  `thousand_qty` double DEFAULT NULL,
  `thousand_amount` decimal(20,2) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_terms`
--

CREATE TABLE `document_terms` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(100) NOT NULL,
  `body` text NOT NULL,
  `applies_to` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`applies_to`)),
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_terms`
--

INSERT INTO `document_terms` (`id`, `title`, `body`, `applies_to`, `is_default`, `status`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Payment', 'Cash or A/C Payee Cheque in favor of “Tetra Technology Ltd.”', '[\"quotation\",\"order\"]', 1, 1, 1, '2026-11-29 09:52:00', '2026-11-29 09:52:00'),
(2, 'AIT & VAT', 'Buyer will pay AIT & VAT according the rules if necessary.', '[\"quotation\",\"order\"]', 1, 1, 2, '2026-11-29 09:52:00', '2026-11-29 09:52:00'),
(3, 'Delivery', 'After payment confirmation', '[\"quotation\",\"order\"]', 1, 1, 3, '2026-11-29 09:52:00', '2026-11-29 09:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `domain_configs`
--

CREATE TABLE `domain_configs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(191) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `domain` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `config` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `domain_configs`
--



-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `emp_id` varchar(255) DEFAULT NULL,
  `designation` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `father` varchar(255) DEFAULT NULL,
  `mother` varchar(255) DEFAULT NULL,
  `nid` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `education` text DEFAULT NULL,
  `joindate` date DEFAULT NULL,
  `emergency_contact` varchar(255) DEFAULT NULL,
  `emergency_contact_name` varchar(255) DEFAULT NULL,
  `attachment` text DEFAULT NULL,
  `salary_allow` enum('Yes','No') NOT NULL DEFAULT 'Yes',
  `salary_amount` decimal(20,2) DEFAULT NULL,
  `bonus_eligibility` enum('Yes','No') NOT NULL DEFAULT 'Yes',
  `loan_amount` decimal(20,2) DEFAULT NULL,
  `loan_paid` decimal(20,2) DEFAULT NULL,
  `loan_due` decimal(20,2) DEFAULT NULL,
  `loan_installment` decimal(20,2) DEFAULT NULL,
  `opening_pf_amount` decimal(20,2) DEFAULT NULL,
  `pf_allow` enum('Yes','No') DEFAULT 'No',
  `pf_amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `type` enum('Official') DEFAULT NULL,
  `position` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `theme_color` varchar(16) DEFAULT NULL,
  `theme_mode` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--



-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `voucher_no` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `expense_by` varchar(255) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Unpaid','Paid','Inactive','Deleted') NOT NULL DEFAULT 'Paid',
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'submitting employee, null when an admin created it'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expenses`
--



-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `ledger_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `ledger_account_id`, `entry_id`, `edit_id`, `edit_at`, `deleted_id`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Breakfast', 61, 1, NULL, NULL, NULL, 'Active', NULL, '2025-08-16 21:08:26', '2026-11-29 14:33:53'),
(2, 'Transport Bill', 73, 1, NULL, NULL, NULL, 'Active', NULL, '2025-08-16 21:08:34', '2026-11-29 14:33:53'),
(3, 'Rent Exp. A/C', 68, 1, 6, '2025-12-18 21:21:58', NULL, 'Active', NULL, '2025-08-16 21:08:40', '2026-11-29 14:33:53'),
(4, 'Utility Bill', 74, 1, NULL, NULL, NULL, 'Active', NULL, '2025-08-16 21:08:45', '2026-11-29 14:33:53'),
(5, 'Repair & Maintenance Exp. A/C - Car', 69, 1, NULL, NULL, NULL, 'Active', NULL, '2025-08-19 13:51:02', '2026-11-29 14:33:53'),
(6, 'Bank Charge', 60, 1, NULL, NULL, NULL, 'Active', NULL, '2025-12-08 17:44:00', '2026-11-29 14:33:53'),
(7, 'Miscellaneous  Exp. A/C', 65, 1, NULL, NULL, NULL, 'Active', NULL, '2025-12-10 02:03:37', '2026-11-29 14:33:53'),
(8, 'Computer Accessories Exp. A/C', 63, 1, NULL, NULL, NULL, 'Active', NULL, '2025-12-10 02:10:47', '2026-11-29 14:33:53'),
(9, 'CNG & Fuel Exp. A/C', 62, 1, NULL, NULL, NULL, 'Active', NULL, '2025-12-10 02:12:59', '2026-11-29 14:33:53'),
(10, 'Entertainment Exp. A/C', 64, 6, NULL, NULL, NULL, 'Active', NULL, '2025-12-10 17:26:11', '2026-11-29 14:33:53'),
(11, 'Supplies Expense A/C', 71, 6, NULL, NULL, NULL, 'Active', NULL, '2025-12-10 17:30:30', '2026-11-29 14:33:53'),
(12, 'Printing Exp. A/C', 67, 6, NULL, NULL, NULL, 'Active', NULL, '2025-12-10 17:56:02', '2026-11-29 14:33:53'),
(13, 'Repair & Maintenance Exp. A/C - Parts , Plotter', 70, 6, NULL, NULL, NULL, 'Active', NULL, '2025-12-18 21:20:04', '2026-11-29 14:33:53'),
(14, 'Overtime Exp. A/C', 66, 6, NULL, NULL, NULL, 'Active', NULL, '2025-12-18 21:46:56', '2026-11-29 14:33:53'),
(15, 'Tour & Travels Exp. A/C', 72, 6, NULL, NULL, NULL, 'Active', NULL, '2025-12-18 21:48:49', '2026-11-29 14:33:53');

-- --------------------------------------------------------

--
-- Table structure for table `expense_details`
--

CREATE TABLE `expense_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `expense_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `qty` varchar(255) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `expense_payment_histories`
--

CREATE TABLE `expense_payment_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `txt_no` varchar(30) DEFAULT NULL,
  `ex_invoice_no` varchar(20) DEFAULT NULL,
  `payment_type` varchar(50) DEFAULT NULL,
  `expense_id` int(11) DEFAULT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `cash_advance_id` int(11) DEFAULT NULL,
  `advance_amount` decimal(20,2) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Approved','Inactive','Deleted') NOT NULL DEFAULT 'Approved',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_payment_histories`
--



-- --------------------------------------------------------

--
-- Table structure for table `extensions`
--

CREATE TABLE `extensions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `act` varchar(40) DEFAULT NULL,
  `name` varchar(40) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `script` text DEFAULT NULL,
  `shortcode` text DEFAULT NULL COMMENT 'object',
  `support` text DEFAULT NULL COMMENT 'help section',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=>enable, 2=>disable',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `extensions`
--

INSERT INTO `extensions` (`id`, `act`, `name`, `description`, `image`, `script`, `shortcode`, `support`, `status`, `created_at`, `updated_at`) VALUES
(1, 'tawk-chat', 'Tawk.to', 'Key location is shown bellow', 'tawky_big.png', '<script>\r\n                        var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();\r\n                        (function(){\r\n                        var s1=document.createElement(\"script\"),s0=document.getElementsByTagName(\"script\")[0];\r\n                        s1.async=true;\r\n                        s1.src=\"https://embed.tawk.to/{{app_key}}\";\r\n                        s1.charset=\"UTF-8\";\r\n                        s1.setAttribute(\"crossorigin\",\"*\");\r\n                        s0.parentNode.insertBefore(s1,s0);\r\n                        })();\r\n                    </script>', '{\"app_key\":{\"title\":\"App Key\",\"value\":\"---\"}}', 'twak.png', 0, '2019-10-18 23:16:05', '2022-03-22 05:22:24'),
(2, 'google-recaptcha2', 'Google Recaptcha 2', 'Key location is shown bellow', 'recaptcha3.png', '\n<script src=\"https://www.google.com/recaptcha/api.js\"></script>\n<div class=\"g-recaptcha\" data-sitekey=\"{{site_key}}\" data-callback=\"verifyCaptcha\"></div>\n<div id=\"g-recaptcha-error\"></div>', '{\"site_key\":{\"title\":\"Site Key\",\"value\":\"---\"},\"secret_key\":{\"title\":\"Secret Key\",\"value\":\"---\"}}', 'recaptcha.png', 0, '2019-10-18 23:16:05', '2024-01-19 11:26:03'),
(3, 'custom-captcha', 'Custom Captcha', 'Just put any random string', 'customcaptcha.png', NULL, '{\"random_key\":{\"title\":\"Random String\",\"value\":\"---\"}}', 'na', 0, '2019-10-18 23:16:05', '2024-01-21 11:21:13'),
(4, 'google-analytics', 'Google Analytics', 'Key location is shown bellow', 'google_analytics.png', '<script async src=\"https://www.googletagmanager.com/gtag/js?id={{app_key}}\"></script>\n                <script>\n                  window.dataLayer = window.dataLayer || [];\n                  function gtag(){dataLayer.push(arguments);}\n                  gtag(\"js\", new Date());\n                \n                  gtag(\"config\", \"{{app_key}}\");\n                </script>', '{\"app_key\":{\"title\":\"App Key\",\"value\":\"---\"}}', 'ganalytics.png', 0, NULL, '2021-05-04 10:19:12');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `festival_bonuses`
--

CREATE TABLE `festival_bonuses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `date` date NOT NULL,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `year` varchar(8) DEFAULT NULL,
  `posting_date` date DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `festival_bonus_details`
--

CREATE TABLE `festival_bonus_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `festival_bonus_id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `join_date` date DEFAULT NULL,
  `bonus_percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `salary_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `basic_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `festival_bonus_payments`
--

CREATE TABLE `festival_bonus_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(40) DEFAULT NULL,
  `date` date NOT NULL,
  `year` varchar(8) DEFAULT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `festival_bonus_detail_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `financial_years`
--

CREATE TABLE `financial_years` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('Open','Closed') NOT NULL DEFAULT 'Open',
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `financial_years`
--

INSERT INTO `financial_years` (`id`, `name`, `start_date`, `end_date`, `status`, `closed_at`, `closed_by`, `note`, `entry_id`, `edit_id`, `edit_at`, `created_at`, `updated_at`) VALUES
(1, 'FY 2026', '2026-01-01', '2026-12-31', 'Open', NULL, NULL, 'The first year of the books.', NULL, NULL, NULL, '2026-11-29 15:55:23', '2026-11-29 15:55:23');

-- --------------------------------------------------------

--
-- Table structure for table `forms`
--

CREATE TABLE `forms` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `act` varchar(40) DEFAULT NULL,
  `form_data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forms`
--

INSERT INTO `forms` (`id`, `act`, `form_data`, `created_at`, `updated_at`) VALUES
(19, 'buyer_kyc', '{\"buyer_name\":{\"name\":\"Buyer name\",\"label\":\"buyer_name\",\"is_required\":\"required\",\"extensions\":\"\",\"options\":[],\"type\":\"text\"},\"buyer_old\":{\"name\":\"Buyer old\",\"label\":\"buyer_old\",\"is_required\":\"required\",\"extensions\":\"\",\"options\":[],\"type\":\"text\"}}', '2024-02-27 19:29:01', '2024-02-28 11:18:07'),
(20, 'supplier_kyc', '{\"supplier_name\":{\"name\":\"Supplier name\",\"label\":\"supplier_name\",\"is_required\":\"required\",\"extensions\":\"\",\"options\":[],\"type\":\"text\"},\"supplier_old\":{\"name\":\"Supplier old\",\"label\":\"supplier_old\",\"is_required\":\"required\",\"extensions\":\"\",\"options\":[],\"type\":\"text\"}}', '2024-02-27 19:31:48', '2024-02-28 11:18:27');

-- --------------------------------------------------------

--
-- Table structure for table `frontends`
--

CREATE TABLE `frontends` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `data_keys` varchar(40) DEFAULT NULL,
  `data_values` longtext DEFAULT NULL,
  `tempname` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `frontends`
--

INSERT INTO `frontends` (`id`, `data_keys`, `data_values`, `tempname`, `created_at`, `updated_at`) VALUES
(1, 'seo.data', '{\"seo_image\":\"1\",\"keywords\":[\"admin\",\"blog\",\"aaaa\",\"ddd\"],\"description\":\"Neque porro quisquam est qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit\",\"social_title\":\"Amlak\",\"social_description\":\"Neque porro quisquam est qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit fff\",\"image\":\"65c6f37a828131707537274.png\"}', NULL, '2020-07-04 23:42:52', '2024-02-09 21:54:39'),
(41, 'cookie.data', '{\"short_desc\":\"This website uses cookies to ensure you get the best experience on our website.\",\"description\":\"<div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">What information do we collect?<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">We gather data from you when you register on our site, submit a request, buy any services, react to an overview, or round out a structure. At the point when requesting any assistance or enrolling on our site, as suitable, you might be approached to enter your: name, email address, or telephone number. You may, nonetheless, visit our site anonymously.<\\/p><\\/div><div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">How do we protect your information?<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">All provided delicate\\/credit data is sent through Stripe.<br>After an exchange, your private data (credit cards, social security numbers, financials, and so on) won\'t be put away on our workers.<\\/p><\\/div><div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">Do we disclose any information to outside parties?<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">We don\'t sell, exchange, or in any case move to outside gatherings by and by recognizable data. This does exclude confided in outsiders who help us in working our site, leading our business, or adjusting you, since those gatherings consent to keep this data private. We may likewise deliver your data when we accept discharge is suitable to follow the law, implement our site strategies, or ensure our own or others\' rights, property, or wellbeing.<\\/p><\\/div><div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">Children\'s Online Privacy Protection Act Compliance<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">We are consistent with the prerequisites of COPPA (Children\'s Online Privacy Protection Act), we don\'t gather any data from anybody under 13 years old. Our site, items, and administrations are completely coordinated to individuals who are in any event 13 years of age or more established.<\\/p><\\/div><div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">Changes to our Privacy Policy<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">If we decide to change our privacy policy, we will post those changes on this page.<\\/p><\\/div><div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">How long we retain your information?<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">At the point when you register for our site, we cycle and keep your information we have about you however long you don\'t erase the record or withdraw yourself (subject to laws and guidelines).<\\/p><\\/div><div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">What we don\\u2019t do with your data<\\/h3><p class=\\\"font-18\\\" style=\\\"margin-right:0px;margin-left:0px;font-size:18px;\\\">We don\'t and will never share, unveil, sell, or in any case give your information to different organizations for the promoting of their items or administrations.<\\/p><\\/div>\",\"status\":0}', NULL, '2020-07-04 23:42:52', '2026-11-30 04:53:13'),
(42, 'policy_pages.element', '{\"title\":\"Privacy Policy\",\"details\":\"<p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;color:rgb(0,0,0);font-family:\'Open Sans\', Arial, sans-serif;font-size:14px;letter-spacing:normal;\\\">Contrary to popular belief, Lorem Ipsum is not simply random text. It has roots in a piece of classical Latin literature from 45 BC, making it over 2000 years old. Richard McClintock, a Latin professor at Hampden-Sydney College in Virginia, looked up one of the more obscure Latin words, consectetur, from a Lorem Ipsum passage, and going through the cites of the word in classical literature, discovered the undoubtable source. Lorem Ipsum comes from sections 1.10.32 and 1.10.33 of \\\"de Finibus Bonorum et Malorum\\\" (The Extremes of Good and Evil) by Cicero, written in 45 BC. This book is a treatise on the theory of ethics, very popular during the Renaissance. The first line of Lorem Ipsum, \\\"Lorem ipsum dolor sit amet..\\\", comes from a line in section 1.10.32.<\\/p><p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;color:rgb(0,0,0);font-family:\'Open Sans\', Arial, sans-serif;font-size:14px;letter-spacing:normal;\\\">The standard chunk of Lorem Ipsum used since the 1500s is reproduced below for those interested. Sections 1.10.32 and 1.10.33 from \\\"de Finibus Bonorum et Malorum\\\" by Cicero are also reproduced in their exact original form, accompanied by English versions from the 1914 translation by H. Rackham.<\\/p>\",\"details_ar\":\"<div>\\u062e\\u0644\\u0627\\u0641\\u0627\\u064b \\u0644\\u0644\\u0627\\u0639\\u062a\\u0642\\u0627\\u062f \\u0627\\u0644\\u0634\\u0627\\u0626\\u0639\\u060c \\u0641\\u0625\\u0646 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645 \\u0644\\u064a\\u0633 \\u0645\\u062c\\u0631\\u062f \\u0646\\u0635 \\u0639\\u0634\\u0648\\u0627\\u0626\\u064a. \\u0644\\u0647\\u0627 \\u062c\\u0630\\u0648\\u0631 \\u0641\\u064a \\u0642\\u0637\\u0639\\u0629 \\u0645\\u0646 \\u0627\\u0644\\u0623\\u062f\\u0628 \\u0627\\u0644\\u0644\\u0627\\u062a\\u064a\\u0646\\u064a \\u0627\\u0644\\u0643\\u0644\\u0627\\u0633\\u064a\\u0643\\u064a \\u0645\\u0646 45 \\u0642\\u0628\\u0644 \\u0627\\u0644\\u0645\\u064a\\u0644\\u0627\\u062f\\u060c \\u0645\\u0645\\u0627 \\u064a\\u062c\\u0639\\u0644\\u0647\\u0627 \\u0623\\u0643\\u062b\\u0631 \\u0645\\u0646 2000 \\u0633\\u0646\\u0629. \\u0642\\u0627\\u0645 \\u0631\\u064a\\u062a\\u0634\\u0627\\u0631\\u062f \\u0645\\u0643\\u0644\\u064a\\u0646\\u062a\\u0648\\u0643\\u060c \\u0623\\u0633\\u062a\\u0627\\u0630 \\u0627\\u0644\\u0644\\u063a\\u0629 \\u0627\\u0644\\u0644\\u0627\\u062a\\u064a\\u0646\\u064a\\u0629 \\u0641\\u064a \\u0643\\u0644\\u064a\\u0629 \\u0647\\u0627\\u0645\\u0628\\u062f\\u0646 \\u0633\\u064a\\u062f\\u0646\\u064a \\u0641\\u064a \\u0641\\u064a\\u0631\\u062c\\u064a\\u0646\\u064a\\u0627\\u060c \\u0628\\u0627\\u0644\\u0628\\u062d\\u062b \\u0639\\u0646 \\u0648\\u0627\\u062d\\u062f\\u0629 \\u0645\\u0646 \\u0623\\u0643\\u062b\\u0631 \\u0627\\u0644\\u0643\\u0644\\u0645\\u0627\\u062a \\u0627\\u0644\\u0644\\u0627\\u062a\\u064a\\u0646\\u064a\\u0629 \\u063a\\u0645\\u0648\\u0636\\u064b\\u0627\\u060c \\u0648\\u0647\\u064a consectetur\\u060c \\u0645\\u0646 \\u0645\\u0642\\u0637\\u0639 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645\\u060c \\u0648\\u0645\\u0646 \\u062e\\u0644\\u0627\\u0644 \\u062a\\u0635\\u0641\\u062d \\u0645\\u0631\\u0627\\u062c\\u0639 \\u0627\\u0644\\u0643\\u0644\\u0645\\u0629 \\u0641\\u064a \\u0627\\u0644\\u0623\\u062f\\u0628 \\u0627\\u0644\\u0643\\u0644\\u0627\\u0633\\u064a\\u0643\\u064a\\u060c \\u0627\\u0643\\u062a\\u0634\\u0641 \\u0627\\u0644\\u0645\\u0635\\u062f\\u0631 \\u0627\\u0644\\u0630\\u064a \\u0644\\u0627 \\u0634\\u0643 \\u0641\\u064a\\u0647. \\u064a\\u0623\\u062a\\u064a \\u0646\\u0635 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645 \\u0645\\u0646 \\u0627\\u0644\\u0623\\u0642\\u0633\\u0627\\u0645 1.10.32 \\u06481.10.33 \\u0645\\u0646 \\u0643\\u062a\\u0627\\u0628 \\\"de Finibus Bonorum et Malorum\\\" (\\u0623\\u0642\\u0635\\u0649 \\u0627\\u0644\\u062e\\u064a\\u0631 \\u0648\\u0627\\u0644\\u0634\\u0631) \\u0644\\u0634\\u064a\\u0634\\u0631\\u0648\\u0646\\u060c \\u0648\\u0627\\u0644\\u0630\\u064a \\u0643\\u062a\\u0628\\u0647 \\u0639\\u0627\\u0645 45 \\u0642\\u0628\\u0644 \\u0627\\u0644\\u0645\\u064a\\u0644\\u0627\\u062f. \\u0647\\u0630\\u0627 \\u0627\\u0644\\u0643\\u062a\\u0627\\u0628 \\u0639\\u0628\\u0627\\u0631\\u0629 \\u0639\\u0646 \\u0623\\u0637\\u0631\\u0648\\u062d\\u0629 \\u0639\\u0646 \\u0646\\u0638\\u0631\\u064a\\u0629 \\u0627\\u0644\\u0623\\u062e\\u0644\\u0627\\u0642\\u060c \\u0648\\u0627\\u0644\\u062a\\u064a \\u062d\\u0638\\u064a\\u062a \\u0628\\u0634\\u0639\\u0628\\u064a\\u0629 \\u0643\\u0628\\u064a\\u0631\\u0629 \\u062e\\u0644\\u0627\\u0644 \\u0639\\u0635\\u0631 \\u0627\\u0644\\u0646\\u0647\\u0636\\u0629. \\u0627\\u0644\\u0633\\u0637\\u0631 \\u0627\\u0644\\u0623\\u0648\\u0644 \\u0645\\u0646 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645\\u060c \\\"Lorem ipsum dolor sit amet..\\\"\\u060c \\u064a\\u0623\\u062a\\u064a \\u0645\\u0646 \\u0633\\u0637\\u0631 \\u0641\\u064a \\u0627\\u0644\\u0642\\u0633\\u0645 1.10.32.<\\/div><div><br><\\/div><div>\\u0627\\u0644\\u062c\\u0632\\u0621 \\u0627\\u0644\\u0642\\u064a\\u0627\\u0633\\u064a \\u0645\\u0646 \\u0646\\u0635 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645 \\u0627\\u0644\\u0645\\u0633\\u062a\\u062e\\u062f\\u0645 \\u0645\\u0646\\u0630 \\u0627\\u0644\\u0642\\u0631\\u0646 \\u0627\\u0644\\u0633\\u0627\\u062f\\u0633 \\u0639\\u0634\\u0631 \\u0645\\u0643\\u0631\\u0631 \\u0623\\u062f\\u0646\\u0627\\u0647 \\u0644\\u0644\\u0645\\u0647\\u062a\\u0645\\u064a\\u0646. \\u062a\\u0645 \\u0623\\u064a\\u0636\\u064b\\u0627 \\u0625\\u0639\\u0627\\u062f\\u0629 \\u0625\\u0646\\u062a\\u0627\\u062c \\u0627\\u0644\\u0623\\u0642\\u0633\\u0627\\u0645 1.10.32 \\u06481.10.33 \\u0645\\u0646 \\u0643\\u062a\\u0627\\u0628 \\\"de Finibus Bonorum et Malorum\\\" \\u0644\\u0634\\u064a\\u0634\\u0631\\u0648\\u0646 \\u0641\\u064a \\u0634\\u0643\\u0644\\u0647\\u0627 \\u0627\\u0644\\u0623\\u0635\\u0644\\u064a \\u062a\\u0645\\u0627\\u0645\\u064b\\u0627\\u060c \\u0645\\u0635\\u062d\\u0648\\u0628\\u0629 \\u0628\\u0646\\u0633\\u062e \\u0625\\u0646\\u062c\\u0644\\u064a\\u0632\\u064a\\u0629 \\u0645\\u0646 \\u062a\\u0631\\u062c\\u0645\\u0629 \\u0639\\u0627\\u0645 1914 \\u0628\\u0648\\u0627\\u0633\\u0637\\u0629 H. Rackham.<\\/div>\"}', 'basic', '2021-06-09 08:50:42', '2026-11-30 04:53:13'),
(43, 'policy_pages.element', '{\"title\":\"Terms of Service\",\"details\":\"<div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;color:rgb(0,0,0);font-family:\'Open Sans\', Arial, sans-serif;font-size:14px;letter-spacing:normal;\\\">Contrary to popular belief, Lorem Ipsum is not simply random text. It has roots in a piece of classical Latin literature from 45 BC, making it over 2000 years old. Richard McClintock, a Latin professor at Hampden-Sydney College in Virginia, looked up one of the more obscure Latin words, consectetur, from a Lorem Ipsum passage, and going through the cites of the word in classical literature, discovered the undoubtable source. Lorem Ipsum comes from sections 1.10.32 and 1.10.33 of \\\"de Finibus Bonorum et Malorum\\\" (The Extremes of Good and Evil) by Cicero, written in 45 BC. This book is a treatise on the theory of ethics, very popular during the Renaissance. The first line of Lorem Ipsum, \\\"Lorem ipsum dolor sit amet..\\\", comes from a line in section 1.10.32.<\\/p><p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;color:rgb(0,0,0);font-family:\'Open Sans\', Arial, sans-serif;font-size:14px;letter-spacing:normal;\\\">The standard chunk of Lorem Ipsum used since the 1500s is reproduced below for those interested. Sections 1.10.32 and 1.10.33 from \\\"de Finibus Bonorum et Malorum\\\" by Cicero are also reproduced in their exact original form, accompanied by English versions from the 1914 translation by H. Rackham.<\\/p><\\/div>\",\"details_ar\":\"<p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;\\\"><font color=\\\"#000000\\\" face=\\\"Open Sans, Arial, sans-serif\\\"><span style=\\\"font-size:14px;letter-spacing:normal;\\\">\\u062e\\u0644\\u0627\\u0641\\u0627\\u064b \\u0644\\u0644\\u0627\\u0639\\u062a\\u0642\\u0627\\u062f \\u0627\\u0644\\u0634\\u0627\\u0626\\u0639\\u060c \\u0641\\u0625\\u0646 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645 \\u0644\\u064a\\u0633 \\u0645\\u062c\\u0631\\u062f \\u0646\\u0635 \\u0639\\u0634\\u0648\\u0627\\u0626\\u064a. \\u0644\\u0647\\u0627 \\u062c\\u0630\\u0648\\u0631 \\u0641\\u064a \\u0642\\u0637\\u0639\\u0629 \\u0645\\u0646 \\u0627\\u0644\\u0623\\u062f\\u0628 \\u0627\\u0644\\u0644\\u0627\\u062a\\u064a\\u0646\\u064a \\u0627\\u0644\\u0643\\u0644\\u0627\\u0633\\u064a\\u0643\\u064a \\u0645\\u0646 45 \\u0642\\u0628\\u0644 \\u0627\\u0644\\u0645\\u064a\\u0644\\u0627\\u062f\\u060c \\u0645\\u0645\\u0627 \\u064a\\u062c\\u0639\\u0644\\u0647\\u0627 \\u0623\\u0643\\u062b\\u0631 \\u0645\\u0646 2000 \\u0633\\u0646\\u0629. \\u0642\\u0627\\u0645 \\u0631\\u064a\\u062a\\u0634\\u0627\\u0631\\u062f \\u0645\\u0643\\u0644\\u064a\\u0646\\u062a\\u0648\\u0643\\u060c \\u0623\\u0633\\u062a\\u0627\\u0630 \\u0627\\u0644\\u0644\\u063a\\u0629 \\u0627\\u0644\\u0644\\u0627\\u062a\\u064a\\u0646\\u064a\\u0629 \\u0641\\u064a \\u0643\\u0644\\u064a\\u0629 \\u0647\\u0627\\u0645\\u0628\\u062f\\u0646 \\u0633\\u064a\\u062f\\u0646\\u064a \\u0641\\u064a \\u0641\\u064a\\u0631\\u062c\\u064a\\u0646\\u064a\\u0627\\u060c \\u0628\\u0627\\u0644\\u0628\\u062d\\u062b \\u0639\\u0646 \\u0648\\u0627\\u062d\\u062f\\u0629 \\u0645\\u0646 \\u0623\\u0643\\u062b\\u0631 \\u0627\\u0644\\u0643\\u0644\\u0645\\u0627\\u062a \\u0627\\u0644\\u0644\\u0627\\u062a\\u064a\\u0646\\u064a\\u0629 \\u063a\\u0645\\u0648\\u0636\\u064b\\u0627\\u060c \\u0648\\u0647\\u064a consectetur\\u060c \\u0645\\u0646 \\u0645\\u0642\\u0637\\u0639 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645\\u060c \\u0648\\u0645\\u0646 \\u062e\\u0644\\u0627\\u0644 \\u062a\\u0635\\u0641\\u062d \\u0645\\u0631\\u0627\\u062c\\u0639 \\u0627\\u0644\\u0643\\u0644\\u0645\\u0629 \\u0641\\u064a \\u0627\\u0644\\u0623\\u062f\\u0628 \\u0627\\u0644\\u0643\\u0644\\u0627\\u0633\\u064a\\u0643\\u064a\\u060c \\u0627\\u0643\\u062a\\u0634\\u0641 \\u0627\\u0644\\u0645\\u0635\\u062f\\u0631 \\u0627\\u0644\\u0630\\u064a \\u0644\\u0627 \\u0634\\u0643 \\u0641\\u064a\\u0647. \\u064a\\u0623\\u062a\\u064a \\u0646\\u0635 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645 \\u0645\\u0646 \\u0627\\u0644\\u0623\\u0642\\u0633\\u0627\\u0645 1.10.32 \\u06481.10.33 \\u0645\\u0646 \\u0643\\u062a\\u0627\\u0628 \\\"de Finibus Bonorum et Malorum\\\" (\\u0623\\u0642\\u0635\\u0649 \\u0627\\u0644\\u062e\\u064a\\u0631 \\u0648\\u0627\\u0644\\u0634\\u0631) \\u0644\\u0634\\u064a\\u0634\\u0631\\u0648\\u0646\\u060c \\u0648\\u0627\\u0644\\u0630\\u064a \\u0643\\u062a\\u0628\\u0647 \\u0639\\u0627\\u0645 45 \\u0642\\u0628\\u0644 \\u0627\\u0644\\u0645\\u064a\\u0644\\u0627\\u062f. \\u0647\\u0630\\u0627 \\u0627\\u0644\\u0643\\u062a\\u0627\\u0628 \\u0639\\u0628\\u0627\\u0631\\u0629 \\u0639\\u0646 \\u0623\\u0637\\u0631\\u0648\\u062d\\u0629 \\u0639\\u0646 \\u0646\\u0638\\u0631\\u064a\\u0629 \\u0627\\u0644\\u0623\\u062e\\u0644\\u0627\\u0642\\u060c \\u0648\\u0627\\u0644\\u062a\\u064a \\u062d\\u0638\\u064a\\u062a \\u0628\\u0634\\u0639\\u0628\\u064a\\u0629 \\u0643\\u0628\\u064a\\u0631\\u0629 \\u062e\\u0644\\u0627\\u0644 \\u0639\\u0635\\u0631 \\u0627\\u0644\\u0646\\u0647\\u0636\\u0629. \\u0627\\u0644\\u0633\\u0637\\u0631 \\u0627\\u0644\\u0623\\u0648\\u0644 \\u0645\\u0646 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645\\u060c \\\"Lorem ipsum dolor sit amet..\\\"\\u060c \\u064a\\u0623\\u062a\\u064a \\u0645\\u0646 \\u0633\\u0637\\u0631 \\u0641\\u064a \\u0627\\u0644\\u0642\\u0633\\u0645 1.10.32.<\\/span><\\/font><\\/p><p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;\\\"><font color=\\\"#000000\\\" face=\\\"Open Sans, Arial, sans-serif\\\"><span style=\\\"font-size:14px;letter-spacing:normal;\\\"><br><\\/span><\\/font><\\/p><p style=\\\"margin-right:0px;margin-bottom:15px;margin-left:0px;padding:0px;text-align:justify;\\\"><font color=\\\"#000000\\\" face=\\\"Open Sans, Arial, sans-serif\\\"><span style=\\\"font-size:14px;letter-spacing:normal;\\\">\\u0627\\u0644\\u062c\\u0632\\u0621 \\u0627\\u0644\\u0642\\u064a\\u0627\\u0633\\u064a \\u0645\\u0646 \\u0646\\u0635 \\u0644\\u0648\\u0631\\u064a\\u0645 \\u0625\\u064a\\u0628\\u0633\\u0648\\u0645 \\u0627\\u0644\\u0645\\u0633\\u062a\\u062e\\u062f\\u0645 \\u0645\\u0646\\u0630 \\u0627\\u0644\\u0642\\u0631\\u0646 \\u0627\\u0644\\u0633\\u0627\\u062f\\u0633 \\u0639\\u0634\\u0631 \\u0645\\u0643\\u0631\\u0631 \\u0623\\u062f\\u0646\\u0627\\u0647 \\u0644\\u0644\\u0645\\u0647\\u062a\\u0645\\u064a\\u0646. \\u062a\\u0645 \\u0623\\u064a\\u0636\\u064b\\u0627 \\u0625\\u0639\\u0627\\u062f\\u0629 \\u0625\\u0646\\u062a\\u0627\\u062c \\u0627\\u0644\\u0623\\u0642\\u0633\\u0627\\u0645 1.10.32 \\u06481.10.33 \\u0645\\u0646 \\u0643\\u062a\\u0627\\u0628 \\\"de Finibus Bonorum et Malorum\\\" \\u0644\\u0634\\u064a\\u0634\\u0631\\u0648\\u0646 \\u0641\\u064a \\u0634\\u0643\\u0644\\u0647\\u0627 \\u0627\\u0644\\u0623\\u0635\\u0644\\u064a \\u062a\\u0645\\u0627\\u0645\\u064b\\u0627\\u060c \\u0645\\u0635\\u062d\\u0648\\u0628\\u0629 \\u0628\\u0646\\u0633\\u062e \\u0625\\u0646\\u062c\\u0644\\u064a\\u0632\\u064a\\u0629 \\u0645\\u0646 \\u062a\\u0631\\u062c\\u0645\\u0629 \\u0639\\u0627\\u0645 1914 \\u0628\\u0648\\u0627\\u0633\\u0637\\u0629 H. Rackham.<\\/span><\\/font><\\/p>\"}', 'basic', '2021-06-09 08:51:18', '2026-11-30 04:53:13'),
(44, 'maintenance.data', '{\"description\":\"<div class=\\\"mb-5\\\" style=\\\"color:rgb(111,111,111);font-family:Nunito, sans-serif;margin-bottom:3rem;\\\"><h3 class=\\\"mb-3\\\" style=\\\"text-align:center;font-weight:600;line-height:1.3;font-size:24px;font-family:Exo, sans-serif;color:rgb(54,54,54);\\\">What information do we collect?<\\/h3><p class=\\\"font-18\\\" style=\\\"text-align:center;margin-right:0px;margin-left:0px;font-size:18px;\\\">We gather data from you when you register on our site, submit a request, buy any services, react to an overview, or round out a structure. At the point when requesting any assistance or enrolling on our site, as suitable, you might be approached to enter your: name, email address, or telephone number. You may, nonetheless, visit our site anonymously.<\\/p><\\/div>\"}', NULL, '2020-07-04 23:42:52', '2026-11-30 04:53:13'),
(141, 'hero_section.content', '{\"kicker\":\"YOUR TECHNOLOGY PARTNER SINCE 2013\",\"title_line_one\":\"Advanced Technology &\",\"title_line_two\":\"Automation Solutions for\",\"title_line_three\":\"RMG Industries\",\"industries\":\"CAD\\/CAM * Cutting * Printing * Embroidery * Sewing * Automation * Finishing\",\"description\":\"etra Technology Ltd. is a trusted technology and automation solutions provider serving Bangladesh\'s apparel and textile industries since 2013.\\r\\n\\r\\nWe deliver comprehensive machinery, CAD\\/CAM software, printing technology, sewing automation, spare parts, and professional technical support. Our solutions help manufacturers improve productivity, reduce production costs, enhance operational efficiency, and achieve consistent product quality.\\r\\n\\r\\nOur Commitment: Empowering manufacturers through innovation, technology, and reliable support.eds!\",\"primary_button\":\"Request an Offer\",\"primary_url\":\"\\/contact\",\"secondary_button\":\"Contact Us\",\"secondary_url\":\"\\/contact\",\"_once\":\"2ed5bb74-c0c0-4281-be91-b03cd84c5ae6\"}', NULL, '2026-01-25 06:57:20', '2026-12-03 10:18:05'),
(142, 'who_we_are_section.content', '{\"title\":\"Who We Are\",\"description\":\"<p style=\\\"margin-right:0px;margin-bottom:20px;margin-left:0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;font-size:1.1rem;line-height:1.8;color:rgb(100,116,139);letter-spacing:normal;background-color:rgb(255,245,245);\\\"><strong style=\\\"margin:0px;padding:0px;\\\">Tetra Technology Ltd.<\\/strong>, founded in 2013, is a leading technology and automation solutions provider for the Apparel and Textile industries in Bangladesh.<\\/p><p style=\\\"margin-right:0px;margin-bottom:20px;margin-left:0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;font-size:1.1rem;line-height:1.8;color:rgb(100,116,139);letter-spacing:normal;background-color:rgb(255,245,245);\\\">The company focuses on delivering smart, efficient, and sustainable solutions that help manufacturers reduce production costs, improve productivity, and ensure consistent product quality.<\\/p><p style=\\\"margin-right:0px;margin-bottom:20px;margin-left:0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;font-size:1.1rem;line-height:1.8;color:rgb(100,116,139);letter-spacing:normal;background-color:rgb(255,245,245);\\\">With strong expertise in CAD\\/CAM, Printing, Embroidery &amp; Finishing systems, automation technologies, and industrial solutions, Tetra Technology Ltd. supports a wide range of industries including ready-made garments, textile apparel, retail, and packaging.<\\/p><p style=\\\"margin-right:0px;margin-bottom:20px;margin-left:0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;font-size:1.1rem;line-height:1.8;color:rgb(100,116,139);letter-spacing:normal;background-color:rgb(255,245,245);\\\">Our solutions are designed to simplify complex processes, enable faster decision-making, and enhance operational efficiency.<\\/p>\"}', NULL, '2026-01-25 09:03:01', '2026-11-30 04:53:13'),
(143, 'who_we_are_section.element', '{\"icon\":\"<i class=\\\"fas fa-laptop\\\"><\\/i>\",\"title\":\"CAD\\/CAM Solutions\",\"designation\":\"Advanced pattern making and grading\"}', NULL, '2026-01-25 09:06:32', '2026-01-25 09:06:32'),
(144, 'who_we_are_section.element', '{\"icon\":\"<i class=\\\"fas fa-robot\\\"><\\/i>\",\"title\":\"Automation\",\"designation\":\"Industry 4.0 ready solutions\"}', NULL, '2026-01-25 09:08:27', '2026-01-25 09:08:27'),
(145, 'who_we_are_section.element', '{\"icon\":\"<i class=\\\"fas fa-print\\\"><\\/i>\",\"title\":\"Printing Systems\",\"designation\":\"High-speed digital printing\"}', NULL, '2026-01-25 09:09:16', '2026-01-25 09:09:16'),
(146, 'who_we_are_section.element', '{\"icon\":\"<i class=\\\"fas fa-cut\\\"><\\/i>\",\"title\":\"Cutting Technology\",\"designation\":\"Precision cutting solutions\"}', NULL, '2026-01-25 09:09:45', '2026-01-25 09:09:45'),
(147, 'success_factor_section.content', '{\"title\":\"The Success Factor\",\"description\":\"<span style=\\\"color:rgb(102,102,102);font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;font-size:14px;letter-spacing:normal;text-align:center;background-color:rgb(255,245,245);\\\">Tetra Technology Ltd. provides an array of cutting-edge technology and automation solutions. Whether it\'s streamlining operations or enhancing product quality, you\'re sure to experience excellence with our industry-leading services.<\\/span>\"}', NULL, '2026-01-25 09:15:23', '2026-01-25 09:15:23'),
(148, 'success_factor_section.element', '{\"has_image\":\"1\",\"title\":\"Innovation\",\"designation\":\"We are always developing new ideas and technology in order to keep heightening the standard of excellence in everything we do.\",\"icon\":\"6975df538f2521769332563.jpg\"}', NULL, '2026-01-25 09:16:03', '2026-01-25 09:16:03'),
(149, 'success_factor_section.element', '{\"has_image\":\"1\",\"title\":\"Quality\",\"designation\":\"Quality is essential to everything we do and deliver, and we simply do not compromise on our standards.\",\"icon\":\"6975df6d6ae7b1769332589.jpg\"}', NULL, '2026-01-25 09:16:29', '2026-01-25 09:16:29'),
(150, 'success_factor_section.element', '{\"has_image\":\"1\",\"title\":\"Passion\",\"designation\":\"We are passionate about textile machinery and production processes to ensure the best results.\",\"icon\":\"6975df85762ad1769332613.jpg\"}', NULL, '2026-01-25 09:16:53', '2026-01-25 09:16:53'),
(151, 'success_factor_section.element', '{\"has_image\":\"1\",\"title\":\"Textile machines\",\"designation\":\"They need to be maintained to ensure high quality output, reproducibility, and efficiency that you have come to expect.\",\"icon\":\"6975df9f5a5861769332639.jpg\"}', NULL, '2026-01-25 09:17:19', '2026-01-25 09:17:19'),
(152, 'trusted_brands_section.content', '{\"title\":\"Our Trusted Brands\"}', NULL, '2026-01-25 09:32:20', '2026-01-25 09:32:20'),
(153, 'trusted_brands_section.element', '{\"has_image\":\"1\",\"name\":\"Gemini\",\"url\":\"#\",\"logo\":\"6975e45fa1c0a1769333855.png\"}', NULL, '2026-01-25 09:37:35', '2026-01-25 09:37:35'),
(154, 'trusted_brands_section.element', '{\"has_image\":\"1\",\"name\":\"Gemini 2\",\"url\":\"#\",\"logo\":\"6975e508745481769334024.png\"}', NULL, '2026-01-25 09:40:24', '2026-01-25 09:40:24'),
(155, 'trusted_brands_section.element', '{\"has_image\":\"1\",\"name\":\"Gemeni 3\",\"url\":\"#\",\"logo\":\"6975e536f3de11769334070.png\"}', NULL, '2026-01-25 09:41:10', '2026-01-25 09:41:11'),
(156, 'trusted_brands_section.element', '{\"has_image\":\"1\",\"name\":\"Gemini 4\",\"url\":\"#\",\"logo\":\"6975e555d1e2e1769334101.png\"}', NULL, '2026-01-25 09:41:41', '2026-01-25 09:41:41'),
(157, 'trusted_brands_section.element', '{\"has_image\":\"1\",\"name\":\"Gemini 5\",\"url\":\"#\",\"logo\":\"6975e56ee8b701769334126.png\"}', NULL, '2026-01-25 09:42:06', '2026-01-25 09:42:07'),
(158, 'trusted_brands_section.element', '{\"has_image\":\"1\",\"name\":\"Gemini 6\",\"url\":\"#\",\"logo\":\"6975e590a7df61769334160.png\"}', NULL, '2026-01-25 09:42:40', '2026-01-25 09:42:40'),
(159, 'solutions_section.content', '{\"title\":\"Solutions\"}', NULL, '2026-01-25 09:50:47', '2026-01-25 09:50:47'),
(160, 'solutions_section.element', '{\"icon\":\"<i class=\\\"fas fa-laptop-code\\\"><\\/i>\",\"title\":\"Product Development\",\"description\":\"Select from 100s of parametrically built basic blocks (patterns) and effortlessly start creating new designs.\",\"content\":\"<ul class=\\\"solution-features\\\" style=\\\"margin:20px 0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;list-style:none;color:rgb(15,23,42);font-size:medium;letter-spacing:normal;\\\"><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Pattern development<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Automatic Grading<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Shape synchronization<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Custom size charts<\\/li><\\/ul>\"}', NULL, '2026-01-25 09:52:30', '2026-01-25 09:52:30'),
(161, 'solutions_section.element', '{\"icon\":\"<i class=\\\"fab fa-autoprefixer\\\"><\\/i>\",\"title\":\"Automation\",\"description\":\"Special automated features for planning, nesting, and cutting.\",\"content\":\"<ul class=\\\"solution-features\\\" style=\\\"margin:20px 0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;list-style:none;color:rgb(15,23,42);font-size:medium;letter-spacing:normal;\\\"><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Automatic nesting for stripes &amp; plaids<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Tubular or folded fabrics handling<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Fabric shading defect compensation<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Import\\/export from any CAD system<\\/li><\\/ul>\"}', NULL, '2026-01-25 09:53:20', '2026-11-30 04:53:13'),
(162, 'solutions_section.element', '{\"icon\":\"<i class=\\\"fas fa-industry\\\"><\\/i>\",\"title\":\"Industry 4.0\",\"description\":\"Move forward towards Industry 4.0 with automated digitizing.\",\"content\":\"<ul class=\\\"solution-features\\\" style=\\\"margin:20px 0px;padding:0px;font-family:\'Segoe UI\', \'system-ui\', \'-apple-system\', sans-serif;list-style:none;color:rgb(15,23,42);font-size:medium;letter-spacing:normal;\\\"><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Digitizer EXPERT system<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Native format compatibility<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Multi-file type import<\\/li><li style=\\\"margin:0px;padding:8px 0px;border-bottom:1px solid rgba(0,0,0,0.05);color:rgb(100,116,139);\\\">Real-time data capture<\\/li><\\/ul>\"}', NULL, '2026-01-25 09:53:58', '2026-01-25 09:53:58'),
(163, 'contact_section.content', '{\"kicker\":\"Contact Us\",\"title\":\"Let\'s talk about your equipment needs.\",\"description\":\"Connect with Tetra Technology Ltd. for advanced Garments machinery, CAD\\/CAM solutions, Sewing automation technology, Printing Solution, spare parts, and professional technical support. Our team is ready to understand your requirements and help your business improve productivity, efficiency, and manufacturing performance.\",\"info_label\":\"CONTACT DETAILS\",\"info_title\":\"Connect with Our Offices in Bangladesh\",\"primary_office_title\":\"Head Office \\u2013 Dhaka\",\"secondary_office_title\":\"Chittagong Office\",\"form_label\":\"SEND AN INQUIRY\",\"form_title\":\"How Can We Help Your Business?\",\"name_label\":\"Full Name\",\"email_label\":\"Email\",\"phone_label\":\"Phone\",\"subject_label\":\"Subject\",\"message_label\":\"Message\",\"submit_label\":\"Send Inquiry\",\"map_label\":\"Location\",\"map_title\":\"Visit TETRA Technology Ltd.\",\"map_description\":\"Visit our offices in Dhaka and Chattogram, Bangladesh. Connect with our team for garment machinery, CAD\\/CAM solutions, sewing automation, printing technology, spare parts, and professional technical support.\",\"_once\":\"36d94913-7198-4d74-85eb-5ac0762fb050\"}', NULL, '2026-01-25 10:11:28', '2026-12-03 10:03:05'),
(164, 'our_values_section.content', '{\"label\":\"Our Values\",\"title\":\"Our Values\"}', NULL, '2026-01-25 10:32:01', '2026-06-24 05:12:16'),
(165, 'our_values_section.element', '{\"title\":\"Innovation\",\"description\":\"We embrace advanced technology and innovative solutions to help manufacturers improve productivity and stay competitive.\",\"_once\":\"af97d359-407d-45b7-b34d-1fe0dda91798\"}', NULL, '2026-01-25 10:32:30', '2026-12-03 10:42:31'),
(166, 'our_values_section.element', '{\"title\":\"Partnership\",\"description\":\"We build long-term relationships with our customers and global technology partners through trust, collaboration, and dedicated support.\",\"_once\":\"09634313-860b-4ed9-9f33-d769addbd994\"}', NULL, '2026-01-25 10:33:08', '2026-12-03 10:42:48'),
(167, 'our_values_section.element', '{\"title\":\"Sustainability\",\"description\":\"We promote efficient manufacturing solutions that reduce waste, optimize resources, and support a more sustainable industr\",\"_once\":\"cb5f1c96-500b-4ac9-83ac-31fede7e1b77\"}', NULL, '2026-01-25 10:33:42', '2026-12-03 10:43:08'),
(168, 'our_values_section.element', '{\"title\":\"Excellence\",\"description\":\"We are committed to delivering quality products, reliable machinery, and professional after-sales service to ensure customer satisfaction\",\"_once\":\"307cf620-cbb8-456f-9584-be65a227b248\"}', NULL, '2026-01-25 10:34:18', '2026-12-03 10:43:25'),
(169, 'our_mission_section.content', '{\"label\":\"OUR MISSION\",\"title\":\"Empowering the Future of Apparel & Textile Manufacturing\",\"description\":\"Our mission is to empower Bangladesh\'s apparel and textile industries with innovative technology, advanced machinery, and intelligent automation solutions. We strive to help manufacturers increase productivity, reduce production costs, improve product quality, and optimize manufacturing processes through reliable products and professional technical support.\\r\\n\\r\\nWe are committed to building long-term partnerships and supporting a more efficient, competitive, and sustainable manufacturing industry.\",\"_once\":\"f5de7d12-ee25-4147-a062-ebc1066a56cd\"}', NULL, '2026-01-25 10:36:18', '2026-12-03 10:45:26'),
(170, 'our_vision_section.content', '{\"label\":\"OUR VISION\",\"title\":\"Leading the Future of Apparel & Textile Technology\",\"description\":\"To become Bangladesh\'s most trusted and preferred technology and automation solutions partner for the apparel and textile industries. We aspire to drive industry transformation through continuous innovation, advanced machinery, intelligent automation, and sustainable manufacturing practices, helping our customers achieve global competitiveness and long-term success.\",\"_once\":\"f511d91a-8a83-4177-aef9-a6e3353a528e\"}', NULL, '2026-01-25 10:37:25', '2026-12-03 10:46:48'),
(171, 'management_team_section.element', '{\"has_image\":\"1\",\"name\":\"MD. Ahashanul Haque\",\"designation\":\"Chairman\",\"bio\":\"Chairman\",\"email\":\"info@example.com\",\"phone\":\"01000000000\",\"photo\":\"6975f34bac96a1769337675.jpg\"}', NULL, '2026-01-25 10:41:15', '2026-01-25 10:41:15'),
(172, 'management_team_section.element', '{\"has_image\":\"1\",\"name\":\"Md. Nahidul Islam\",\"designation\":\"Managing Director\",\"email\":\"info@example.com\",\"phone\":\"01000000000\",\"photo\":\"6975f3cf3d1631769337807.jpg\"}', NULL, '2026-01-25 10:43:27', '2026-01-25 10:43:27'),
(173, 'management_team_section.element', '{\"has_image\":\"1\",\"name\":\"MD. Raqibul Islam\",\"designation\":\"Director\",\"email\":\"info@example.com\",\"phone\":\"01000000000\",\"photo\":\"6975f3fac75a91769337850.jpg\"}', NULL, '2026-01-25 10:44:10', '2026-01-25 10:44:10'),
(174, 'products.element', '{\"category_ids\":[\"225\"],\"origin_id\":\"230\",\"product_type\":\"Cad system\",\"name\":\"Fashion & Apparel CAD\",\"description\":\"GeminiCAD grew up witnessing and contributing to the evolution of the manner in which fashion and apparel are designed, produced and marketed.\\n\\nWe learned to master the product lifecycle in many business models such as ready-to-wear, made-to-measure, large or small scale mass production, lohn outsourcing and more.\\n\\nFor more details: www.geminicad.com\",\"features\":\"Creative STUDIO\\n- Pattern making and design\\n- Pattern grading\\n- Measurement management\\n- Product development\\nNest EXPERT\\n- Automatic marker making\\n- Fabric consumption optimization\\n- Fabric wastage reduction\\n- Automatic nesting\\nCut Planner\\n- Spreading and cutting planning\\n- Lay planning\\n- Cutting room optimization\\nPhoto Digitizer\\n- Convert paper patterns into digital CAD files\\n- Pattern digitization\\n- Faster pattern development\\nAutomART\\n- Digital artwork management\\n- Print and cut workflow\\n- Automated decoration production\",\"details\":\"<br>\",\"link_type\":\"detail\",\"company_url\":\"https:\\/\\/geminicad.com\\/\",\"button_text\":\"Visit Site\",\"image\":\"6975fd2b7f0cd1769340203.jpg\",\"catalog\":\"products_6af8430ee5e9b7.53652312.pdf\"}', NULL, '2026-01-25 11:23:23', '2026-11-30 04:53:13'),
(175, 'products.element', '{\"category_ids\":[\"228\",\"229\"],\"origin_id\":\"231\",\"product_type\":\"Inkjet Plotter Machine\",\"name\":\"TDOT 180\\/220 Series\",\"description\":\"Great things happen when thinking outside the box. More brain. More power happens when thinking beyond.\\nThat is exactly what our engineers and designers do, working with passion in creative development.\\nGoing further than conceived, better than permitted and wider than imagined, allowing their senses to feel and\\ntheir creativity to rise.\\nWe have developed a disruptive concept of plotter focusing our attention and efforts on creating value, bringing\\nit to the next level, adding innovative concepts and more to come, breaking the establishment.\\nThat way of braining confers an added value and a personal touch to everything we develop and create, making\\nit distinctively special for everyone we work with.\\nOnly by mixing these elements the TDOT comes to live and only then you realize the bigness of the TDOT and its\\ninnovative future that will change the paradigm of plotting.\\nTDOT, value beyond printing\",\"features\":\"Easy User Interface\\nInverter Mode\\nPaper End\\nQuick & Easy\\nSpeed Pads\\nOptink\\nService Zone\\nAdvanced Top Cover\\nRoll-to-Roll\\nPrint Fit\\nDual Roll\",\"details\":\"<div>Power consumption:70W +<\\/div><div>Power supply:85 \\/ 264 V auto switch<\\/div><div>Inkjet heads:HP 2 \\/ 4<\\/div><div>Paper:Starting at 20 g \\/ m2<\\/div><div>Interface:USB, Wifi &amp; Lan<\\/div><div>Low noise level:&lt; 40 dB<\\/div><div>Inkjet technology:HP 45 or compatible<\\/div><div>File formats accepted:HPGL \\/ ISO \\/ TKT\\/pdf<\\/div>\",\"link_type\":\"company_url\",\"company_url\":\"https:\\/\\/www.tktbrainpower.com\\/\",\"button_text\":\"Visit Site\",\"image\":\"6af8466dd79191794655853.png\",\"catalog\":\"products_6af845fe050315.91838514.pdf\"}', NULL, '2026-01-25 11:29:44', '2026-11-30 04:53:13'),
(176, 'products.element', '{\"has_image\":[\"1\"],\"name\":\"T -JET Pattern Cutter\",\"features\":\"\\u2022 This flat bed pattern cutter plotter is used to cut paper or pattern board pieces, plastic board, white board, craft paper & fiber.\\n\\u2022 It has a maximum plot and cut area of (1500 mm X 1200 mm).\\n\\u2022 It Capable of cutting pattern board\\n\\u2022 Way of fixing vacuum absorbing\\n\\u2022 Driving material import synchronous belt\\n\\u2022 Cutting way-Drawing by HP45 Inkjet, half cutting, whole cutting.\\n\\u2022 Maximum speed 1200mm\\/s\\n\\u2022 Working time-Continuous work, operating computer & cutting at the same time, linear high speed transmission for data.\\n\\u2022 Transmitting port-international standard parallel port RSC232 serial port, Serial Port.\\n\\u2022 Capacity of buffer area: buffer area of large capacity, it can finish high speed transmission for data at a time.\\n\\u2022 Instruction set-International standard HP-GL or PLT from can be selected; it is compatible all kind of CAD software.\\n\\u2022 Tool type-special steel blade.\\n\\u2022 Voltage-AC220V 10% 50 Hz.\",\"image\":\"6975fef0644dc1769340656.jpg\",\"product_type\":\"CUTTING\",\"company_url\":\"\",\"link_type\":\"detail\",\"details\":\"\",\"origin_id\":\"\",\"category_ids\":[]}', NULL, '2026-01-25 11:30:56', '2026-11-30 04:53:13'),
(177, 'products.element', '{\"has_image\":[\"1\"],\"name\":\"Orox i Cut\",\"features\":\"Electronically controlled plate pressure for easy setting and customizable for each cutting profile. Customizable suction settings in multiple cutting profiles to get the perfect sealing of the layer in every situation\\n\\nFor more details: www.orox.it\\/home\\/products\\/icut\",\"image\":\"6975ff4876c081769340744.jpg\",\"product_type\":\"AUTOMATION\",\"company_url\":\"\",\"link_type\":\"detail\",\"details\":\"\",\"origin_id\":\"\",\"category_ids\":[]}', NULL, '2026-01-25 11:32:24', '2026-11-30 04:53:13'),
(178, 'site_settings.content', '{\"company_name\":\"Tetra Technology Ltd.\",\"tagline\":\"Technology and automation solutions for the apparel and textile industries in Bangladesh.\",\"home_label\":\"Home\",\"about_label\":\"About Us\",\"products_label\":\"Products\",\"contact_label\":\"Contacts\",\"quick_links_title\":\"Quick Links\",\"solutions_title\":\"Solutions\",\"products_title\":\"Products\",\"office_title\":\"Head Office\",\"contact_title\":\"Contact Us\",\"head_office\":\"House # 7 (2-A), Road # 14\\/C, Sector # 4, Uttara, Dhaka-1230, Bangladesh\",\"secondary_office\":\"South Khulshi, Zakir Hosen Society, House # 19, Ground Floor, Road # 3, Chittagong\",\"phone_label\":\"Phone\",\"email_label\":\"Email\",\"website_label\":\"Website\",\"phone\":\"01000000000\",\"email\":\"info@example.com\",\"website\":\"www.tetramns.com\",\"location\":\"Dhaka, Bangladesh\",\"copyright_text\":\"All Rights Reserved.\",\"whatsapp\":\"01000000000\",\"facebook_url\":\"\",\"linkedin_url\":\"\",\"youtube_url\":\"\",\"_once\":\"99fd50b7-0369-43b4-ba18-a3d560b4635c\"}', NULL, '2026-06-24 05:12:16', '2026-12-02 11:32:00'),
(179, 'software_section.content', '{\"label\":\"Work Better, Faster, Easier\",\"title\":\"Smart automation for apparel production teams.\",\"description\":\"Tetra Technology Ltd. helps factories modernize with advanced machinery, technical support, spare parts and practical technology guidance.\",\"badge_label\":\"Automation\",\"badge_title\":\"CAD\\/CAM Ready\",\"primary_button\":\"Request an Offer\",\"primary_url\":\"\\/contact\",\"secondary_button\":\"Discover Solutions\",\"secondary_url\":\"\\/products\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(180, 'products.content', '{\"label\":\"Our Products & Solutions\",\"title\":\"Technology for apparel production.\",\"page_kicker\":\"TETRA TECHNOLOGY\",\"page_title\":\"Our Products & Solutions\",\"page_description\":\"CAD-CAM, printing, cutting and automation technologies for modern apparel production.\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(181, 'events_section.content', '{\"kicker\":\"Innovation In Motion\",\"title\":\"Power. Precision. Production.\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(182, 'about_section.content', '{\"kicker\":\"Trusted Technology Partner Since 2013\",\"hero_title\":\"About TETRA Technology Ltd.\",\"hero_description\":\"A leading technology and automation solutions provider for the apparel and textile industries in Bangladesh, delivering innovative solutions that enhance productivity, efficiency, and manufacturing excellence.\",\"label\":\"Who We Are\",\"title\":\"\\u201cSmart Technology. Intelligent Automation. Sustainable Manufacturing.\\u201d\",\"description\":\"<p>Tetra Technology Ltd., established in 2013, is a leading provider of advanced technology and automation solutions for Bangladesh\\u2019s apparel and textile industries.<\\/p><p>We empower manufacturers with innovative, reliable, and cost-effective solutions that help reduce production costs, enhance operational efficiency, increase productivity, and maintain consistent product quality. Through our expertise and commitment to innovation, we support businesses in achieving smarter and more sustainable manufacturing.<\\/p>\",\"_once\":\"2ffeb169-5701-4fbc-adfc-7f55d5090368\"}', NULL, '2026-06-24 05:12:16', '2026-12-03 10:19:38'),
(183, 'software_section.element', '{\"title\":\"Product development\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(184, 'software_section.element', '{\"title\":\"Cutting room automation\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(185, 'software_section.element', '{\"title\":\"Machine support\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(186, 'software_section.element', '{\"title\":\"Parts & service\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(187, 'events_section.element', '{\"label\":\"Software Demo\",\"title\":\"Live product sessions for apparel teams.\",\"button_text\":\"Explore now\",\"url\":\"\\/products\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(188, 'events_section.element', '{\"label\":\"Training\",\"title\":\"Hands-on learning for CAD\\/CAM workflow.\",\"button_text\":\"See solutions\",\"url\":\"\\/products\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(189, 'events_section.element', '{\"label\":\"Showcase\",\"title\":\"Automation solutions presented with impact.\",\"button_text\":\"Contact team\",\"url\":\"\\/contact\"}', NULL, '2026-06-24 05:12:16', '2026-06-24 05:12:16'),
(191, 'catalog_section.content', '{\"label\":\"Company Profile\",\"title\":\"Our Catalog\",\"description\":\"Browse our products and solutions in the digital catalog. Click to open and flip through every page.\",\"button_text\":\"View Catalog\",\"url\":\"https:\\/\\/book.yunzhan365.com\\/sdwvd\\/lcuc\\/mobile\\/index.html\"}', NULL, '2026-11-14 08:11:58', '2026-11-14 08:11:58'),
(192, 'company_profile.content', '{\"kicker\":\"ABOUT US\",\"title\":\"Company Profile\",\"description\":\"<p>Tetra Technology Ltd. is a technology and automation solutions provider for the apparel and textile industries in Bangladesh.<\\/p>\",\"button_text\":\"View Company Profile\"}', NULL, '2026-11-14 08:42:49', '2026-11-14 08:42:49'),
(193, 'management_team.content', '{\"kicker\":\"ABOUT US\",\"title\":\"Management Team\",\"description\":\"The people who lead Tetra Technology Ltd.\"}', NULL, '2026-11-14 08:42:49', '2026-11-14 08:42:49'),
(194, 'management_team.element', '{\"name\":\"MD. Ahashanul Haque\",\"designation\":\"Chairman\",\"mobile\":\"01000000000\",\"email\":\"info@example.com\",\"speech\":\"\",\"featured\":\"0\",\"_once\":\"f6bcc8a9-aac2-4dd9-8304-f03ef00e2322\",\"photo\":\"6b1145865017b1796294022.png\"}', NULL, '2026-11-14 08:42:49', '2026-12-03 10:33:42'),
(195, 'management_team.element', '{\"name\":\"Md. Nahidul Islam\",\"designation\":\"Managing Director\",\"mobile\":\"01000000000\",\"email\":\"info@example.com\",\"speech\":\"Dear Partners, Customers and Friends, It gives me immense pride to celebrate 12 years of Tetra Technology Ltd. A journey defined by innovation, dedication and the pursuit of excellence. Since our founding in 2013, we have focused on delivering smart, efficient and sustainable automation solutions for the Apparel and Textile industries, helping manufacturers reduce costs, improve productivity and achieve consistent product quality.\\r\\n\\r\\nOver the years, our commitment to technology, quality and customer satisfaction has allowed us to expand our expertise across a wide range of industries, including ready-made garments, textile apparel, retail, packaging, furniture and transportation interiors. These achievements are a testament to the hard work and dedication of our team, the trust of our partners and the support of our valued customers.\\r\\n\\r\\nAs we move forward, Tetra Technology Ltd. Remains committed to driving innovation, providing reliable solutions and empowering manufacturers to stay competitive in a rapidly evolving world. Together, we will continue to grow, adapt and contribute to a sustainable and technologically advanced future.\\r\\n\\r\\nOn behalf of the entire Tetra Technology family, I extend my sincere gratitude to everyone who has been part of our journey. Here\'s to building a smarter, faster and more sustainable tomorrow.\",\"featured\":\"1\",\"_once\":\"7a3a451d-5045-47b9-9c9f-c11b889eec7a\",\"photo\":\"6b1145d1678f41796294097.jpg\"}', NULL, '2026-11-14 08:42:49', '2026-12-03 10:34:57'),
(196, 'management_team.element', '{\"name\":\"MD. Raqibul Islam\",\"designation\":\"Director\",\"mobile\":\"01000000000\",\"email\":\"info@example.com\",\"speech\":\"\",\"featured\":\"0\",\"_once\":\"533327dc-24fa-4772-ad51-cef7acd30711\",\"photo\":\"6b114601133b81796294145.jpeg\"}', NULL, '2026-11-14 08:42:49', '2026-12-03 10:35:45'),
(197, 'management_team.element', '{\"name\":\"Md Soni Miah\",\"designation\":\"Director\",\"mobile\":\"01000000000\",\"email\":\"info@example.com\",\"speech\":\"\",\"featured\":\"0\",\"_once\":\"345261a1-b67d-42d3-b263-f0f8f29a7177\",\"photo\":\"6b11465ebb7771796294238.png\"}', NULL, '2026-11-14 08:42:49', '2026-12-03 10:37:18'),
(200, 'product_origins.element', '{\"title\":\"China\"}', NULL, '2026-11-14 08:42:49', '2026-11-14 08:42:49'),
(201, 'product_origins.element', '{\"title\":\"Others\"}', NULL, '2026-11-14 08:42:49', '2026-11-14 08:42:49'),
(206, 'partners_section.content', '{\"label\":\"We are Representing\",\"title\":\"Our Technology Partners and Solutions\",\"description\":\"The brands and technology partners whose solutions we bring to the apparel and textile industries in Bangladesh.\",\"button_text\":\"View all partners\"}', NULL, '2026-11-14 09:47:02', '2026-11-14 09:47:02');
INSERT INTO `frontends` (`id`, `data_keys`, `data_values`, `tempname`, `created_at`, `updated_at`) VALUES
(207, 'partners_section.element', '{\"name\":\"Gemini CAD Systems\",\"tagline\":\"A Lectra Company | Advanced CAD\\/CAM Solutions for the Apparel Industry\",\"url\":\"https:\\/\\/geminicad.com\",\"_once\":\"7d39d743-7e2e-411d-8e2d-f12d3ae3abd8\",\"logo\":\"gemini.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:01:09'),
(208, 'partners_section.element', '{\"name\":\"TKT Brain Power\",\"tagline\":\"Advanced Plotting Technology for the Apparel Industry\",\"url\":\"https:\\/\\/www.tktbrainpower.com\",\"_once\":\"d22ead32-4b30-4838-834b-95d0fef2d4d1\",\"logo\":\"tkt.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:02:31'),
(209, 'partners_section.element', '{\"name\":\"SINAJET\",\"tagline\":\"Intelligent Digital Cutting Solutions\",\"url\":\"https:\\/\\/www.sinajet.net\\/\",\"_once\":\"5e3de3a3-c68d-4f17-bae2-d96e7bd2bf1f\",\"logo\":\"sinajet.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:04:06'),
(210, 'partners_section.element', '{\"logo\":\"t-jet.jpg\",\"name\":\"T-JET\",\"tagline\":\"Plotter \\/ Pattern \\/ Spreading (China)\",\"url\":\"\"}', NULL, '2026-11-14 09:47:02', '2026-11-14 09:47:02'),
(211, 'partners_section.element', '{\"name\":\"Tesan\",\"tagline\":\"Automatic Fabric Spreader (Turkey)\",\"url\":\"https:\\/\\/www.tesan.com.tr\\/\",\"_once\":\"3fad1500-7ca2-4f3b-aae4-33e48c88bab6\",\"logo\":\"tesan.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:05:33'),
(213, 'partners_section.element', '{\"name\":\"YYC Technology\",\"tagline\":\"Focused on High-Precision Cutting Systems\",\"url\":\"https:\\/\\/www.yycutter.cn\",\"_once\":\"ea912a0e-2e67-47d7-8c91-5e8fec4efe17\",\"logo\":\"6b114affb69c81796295423.jpeg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 10:57:03'),
(214, 'partners_section.element', '{\"name\":\"OROX Group\",\"tagline\":\"Advanced Fabric Spreading & Cutting Solutions\",\"url\":\"https:\\/\\/www.oroxgroup.it\\/\",\"_once\":\"33378901-23fe-4f38-96ed-9046001bb2b8\",\"logo\":\"orox.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:06:47'),
(215, 'partners_section.element', '{\"name\":\"Focus Garment Tech\",\"tagline\":\"Complete Garment Machinery & Automation Solutions\",\"url\":\"https:\\/\\/www.focus-gmt-tech.com\\/\",\"_once\":\"8d2e4f0f-f70a-402c-ae55-db319c2024ca\",\"logo\":\"focus.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:17:10'),
(216, 'partners_section.element', '{\"name\":\"Vitoni Automation\",\"tagline\":\"Advanced Garment Sewing & Automation Solutions\",\"url\":\"https:\\/\\/www.focus-gmt-tech.com\\/\",\"_once\":\"ba7173a1-5d6d-49ea-a6c2-eebfb60747f4\",\"logo\":\"vitoni.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:18:56'),
(217, 'partners_section.element', '{\"name\":\"Nisho Apparel Machinery\",\"tagline\":\"Nisho Apparel Machinery\",\"url\":\"https:\\/\\/www.focus-gmt-tech.com\\/\",\"_once\":\"a620d1b0-7070-49be-9ddf-9b370b0500fc\",\"logo\":\"nisho.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:19:33'),
(218, 'partners_section.element', '{\"name\":\"Gbos\",\"tagline\":\"Denim Jeans Laser\",\"url\":\"https:\\/\\/www.gboslaser.com\\/\",\"_once\":\"36dd371e-dd86-497a-a51c-e1a90502319a\",\"logo\":\"gbos.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:26:43'),
(219, 'partners_section.element', '{\"name\":\"YOUCHENG PRINTING\",\"tagline\":\"YANTAI YOUCHENG PRINTING FACILITIES CO., LTD.\",\"url\":\"https:\\/\\/www.yinhuajixie.com\\/\",\"_once\":\"66c122c4-f545-4336-ae78-778808786178\",\"logo\":\"6b11534080e1a1796297536.png\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:32:16'),
(220, 'partners_section.element', '{\"name\":\"Richpeace\",\"tagline\":\"Computerized Embroidery Machines\",\"url\":\"https:\\/\\/www.richpeace.com\\/\",\"_once\":\"98a8a4ab-c9dd-44c0-9cca-bcfc5f3d20b9\",\"logo\":\"richpeace.jpg\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:38:52'),
(221, 'partners_section.element', '{\"name\":\"Yilli\",\"tagline\":\"Pre-and Post-Sewing Equipment Solutions Provider.\",\"url\":\"https:\\/\\/www.ylzq-tech.com\\/\",\"_once\":\"5ffe553c-4262-4dbb-95b6-4a4bcb2c676b\",\"logo\":\"6b1155a0b54a81796298144.png\"}', NULL, '2026-11-14 09:47:02', '2026-12-03 11:42:24'),
(222, 'partners_section.element', '{\"logo\":\"bosen.jpg\",\"name\":\"Bosen Machinery\",\"tagline\":\"\",\"url\":\"\"}', NULL, '2026-11-14 09:47:02', '2026-11-14 09:47:02'),
(224, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Apparel CAD Solution\",\"description\":\"\"}', NULL, '2026-11-14 10:09:03', '2026-11-29 08:32:25'),
(225, 'product_categories.element', '{\"parent_id\":\"224\",\"title\":\"Gemini CAD System (Romania)\",\"description\":\"\"}', NULL, '2026-11-14 10:53:00', '2026-11-29 08:32:25'),
(228, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Plotter Machine\",\"description\":\"\"}', NULL, '2026-11-14 11:03:30', '2026-11-14 11:03:30'),
(229, 'product_categories.element', '{\"parent_id\":\"228\",\"title\":\"TKT Brain Power (Spain)\",\"description\":\"\"}', NULL, '2026-11-14 11:04:06', '2026-11-14 11:39:23'),
(230, 'product_origins.element', '{\"title\":\"Romania\"}', NULL, '2026-11-14 11:07:20', '2026-11-14 11:07:20'),
(231, 'product_origins.element', '{\"title\":\"Spain\"}', NULL, '2026-11-14 11:19:03', '2026-11-14 11:19:03'),
(232, 'product_categories.element', '{\"parent_id\":\"228\",\"title\":\"Jinghui Plotter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:41:36', '2026-11-14 11:42:38'),
(233, 'product_categories.element', '{\"parent_id\":\"228\",\"title\":\"Jindex Plotter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:43:40', '2026-11-29 08:32:25'),
(234, 'product_categories.element', '{\"parent_id\":\"228\",\"title\":\"Sinajet Plotter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:45:17', '2026-11-14 11:45:32'),
(235, 'product_categories.element', '{\"parent_id\":\"228\",\"title\":\"New Power Plotter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:46:02', '2026-11-29 08:32:25'),
(236, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Pattern Cutter Machine\",\"description\":\"\"}', NULL, '2026-11-14 11:46:37', '2026-11-14 11:46:37'),
(237, 'product_categories.element', '{\"parent_id\":\"236\",\"title\":\"Sinajet Pattern Cutter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:47:59', '2026-11-14 11:47:59'),
(238, 'product_categories.element', '{\"parent_id\":\"236\",\"title\":\"New Power Pattern Cutter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:49:03', '2026-11-14 11:49:03'),
(239, 'product_categories.element', '{\"parent_id\":\"236\",\"title\":\"Right Auto Feeding Pattern Cutter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:50:08', '2026-11-14 11:50:08'),
(240, 'product_categories.element', '{\"parent_id\":\"236\",\"title\":\"Auritech Pattern Cutter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:50:48', '2026-11-29 08:32:25'),
(241, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Spreader Machine\",\"description\":\"\"}', NULL, '2026-11-14 11:51:39', '2026-11-14 11:51:39'),
(242, 'product_categories.element', '{\"parent_id\":\"241\",\"title\":\"Tesan Automatic Fabric Spreader Machine\",\"description\":\"\"}', NULL, '2026-11-14 11:52:45', '2026-11-14 11:52:45'),
(243, 'product_categories.element', '{\"parent_id\":\"241\",\"title\":\"YYC Automatic Spreader Machine\",\"description\":\"\"}', NULL, '2026-11-14 11:53:37', '2026-11-14 11:53:37'),
(244, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Auto Cutter Machine\",\"description\":\"\"}', NULL, '2026-11-14 11:55:31', '2026-11-14 11:55:31'),
(245, 'product_categories.element', '{\"parent_id\":\"244\",\"title\":\"YYC Automatic Fabric Cutting Machine (China)\",\"description\":\"\"}', NULL, '2026-11-14 11:56:06', '2026-11-14 11:56:06'),
(246, 'product_categories.element', '{\"parent_id\":\"244\",\"title\":\"Orox Automatic Fabrics Cutting Machine (Italy)\",\"description\":\"\"}', NULL, '2026-11-14 11:56:47', '2026-11-14 11:56:47'),
(247, 'product_categories.element', '{\"parent_id\":\"244\",\"title\":\"Hashima Automatic Fabrics Cutting Machine (Japan)\",\"description\":\"\"}', NULL, '2026-11-14 11:57:37', '2026-11-14 11:57:37'),
(248, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Printing Solution\",\"description\":\"\"}', NULL, '2026-11-14 11:59:26', '2026-11-14 11:59:26'),
(249, 'product_categories.element', '{\"parent_id\":\"248\",\"title\":\"Fully Automatic Oval Screen Printing Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:02:07', '2026-11-14 12:10:05'),
(250, 'product_categories.element', '{\"parent_id\":\"248\",\"title\":\"HYBRID Digital Automatic Screen Printing Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:14:47', '2026-11-14 12:14:47'),
(251, 'product_categories.element', '{\"parent_id\":\"248\",\"title\":\"DTF Inkjet Printer With Powder Shaking Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:17:07', '2026-11-29 08:32:25'),
(252, 'product_categories.element', '{\"parent_id\":\"248\",\"title\":\"UV DTF Printer\",\"description\":\"\"}', NULL, '2026-11-14 12:21:43', '2026-11-14 12:21:43'),
(253, 'product_categories.element', '{\"parent_id\":\"248\",\"title\":\"DTG Textile T-Shirt Printer\",\"description\":\"\"}', NULL, '2026-11-14 12:22:41', '2026-11-29 08:32:25'),
(254, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Heat Press Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:23:59', '2026-11-14 12:23:59'),
(255, 'product_categories.element', '{\"parent_id\":\"254\",\"title\":\"Automatic Heat Press Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:24:31', '2026-11-29 08:32:25'),
(256, 'product_categories.element', '{\"parent_id\":\"254\",\"title\":\"Pneumatic Sublimation Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:24:49', '2026-11-14 12:24:49'),
(257, 'product_categories.element', '{\"parent_id\":\"254\",\"title\":\"Roller Heat Transfer Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:25:08', '2026-11-29 08:32:25'),
(258, 'product_categories.element', '{\"parent_id\":\"254\",\"title\":\"Manual Heat Press Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:25:27', '2026-11-29 08:32:25'),
(259, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Embroidery Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:27:14', '2026-11-14 12:27:14'),
(260, 'product_categories.element', '{\"parent_id\":\"259\",\"title\":\"Richpeace Computerized Lace Embroidery Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:28:21', '2026-11-14 12:28:21'),
(261, 'product_categories.element', '{\"parent_id\":\"259\",\"title\":\"Mixed Chenille Embroidery Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:28:57', '2026-11-14 12:28:57'),
(262, 'product_categories.element', '{\"parent_id\":\"259\",\"title\":\"Richpeace Computerized Mattress Border Embroidery Machine\",\"description\":\"\"}', NULL, '2026-11-14 12:30:10', '2026-11-14 12:30:10'),
(263, 'product_categories.element', '{\"parent_id\":\"236\",\"title\":\"Han Bond Auto Pattern Cutter Machine (China)\",\"description\":\"\"}', NULL, '2026-11-18 08:09:17', '2026-11-18 08:09:17'),
(264, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Dual Function Stand Plotter\\/Cutter\",\"description\":\"\"}', NULL, '2026-11-18 08:10:32', '2026-11-29 08:32:25'),
(265, 'product_categories.element', '{\"parent_id\":\"264\",\"title\":\"Jindex Brand Stand Plotter\\/Cutter Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:15:17', '2026-11-18 08:15:17'),
(266, 'product_categories.element', '{\"parent_id\":\"265\",\"title\":\"Jinghu Brand Stand Plotter\\/Cutter Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:15:42', '2026-11-18 08:15:42'),
(267, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Cutting Room Machinery\",\"description\":\"\"}', NULL, '2026-11-18 08:22:27', '2026-11-18 08:22:27'),
(268, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Straight Knife\",\"description\":\"\"}', NULL, '2026-11-18 08:23:00', '2026-11-18 08:23:00'),
(269, 'product_categories.element', '{\"parent_id\":\"268\",\"title\":\"Band Knife\",\"description\":\"\"}', NULL, '2026-11-18 08:23:20', '2026-11-18 08:23:20'),
(270, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Round Knife Cutting Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:23:36', '2026-11-18 08:23:36'),
(271, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Thread Trimmer Machine & Devices\",\"description\":\"\"}', NULL, '2026-11-18 08:24:00', '2026-11-18 08:24:00'),
(272, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"End Cutter\",\"description\":\"\"}', NULL, '2026-11-18 08:26:37', '2026-11-18 08:26:37'),
(273, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Label \\/ Velcro Cutting Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:26:52', '2026-11-18 08:26:52'),
(274, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Die Cutting Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:27:09', '2026-11-18 08:27:09'),
(275, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Cutting Table\",\"description\":\"\"}', NULL, '2026-11-18 08:27:24', '2026-11-18 08:27:24'),
(276, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Strip\\/Rib\\/Lining Cutting Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:28:07', '2026-11-18 08:28:07'),
(277, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Fabric Inspection Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:28:24', '2026-11-18 08:28:24'),
(278, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Fabric Shrinking Control Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:29:28', '2026-11-18 08:29:28'),
(279, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Fabric Relaxing Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:29:51', '2026-11-29 08:32:25'),
(280, 'product_categories.element', '{\"parent_id\":\"267\",\"title\":\"Marking Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:30:08', '2026-11-18 08:30:08'),
(281, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Finishing Machinery\",\"description\":\"\"}', NULL, '2026-11-18 08:46:28', '2026-11-18 08:46:28'),
(282, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Needle Detector\",\"description\":\"\"}', NULL, '2026-11-18 08:47:15', '2026-11-18 08:47:15'),
(283, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Button Tester Equipment\",\"description\":\"\"}', NULL, '2026-11-18 08:47:34', '2026-11-18 08:47:34'),
(284, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Colour Test Equipment\",\"description\":\"\"}', NULL, '2026-11-18 08:47:48', '2026-11-18 08:47:48'),
(285, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Compact and Straight Linear Fusing Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:48:10', '2026-11-18 08:48:10'),
(286, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Heat Transfer Machine\",\"description\":\"\"}', NULL, '2026-11-18 08:48:25', '2026-11-18 08:48:25'),
(287, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Iron Equipment\",\"description\":\"\"}', NULL, '2026-11-18 09:07:37', '2026-11-18 09:07:37'),
(288, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Vacuum Table Equipment\",\"description\":\"\"}', NULL, '2026-11-18 09:07:55', '2026-11-18 09:07:55'),
(289, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Boiler - Electric \\/ Gas \\/ Oil Fired\",\"description\":\"\"}', NULL, '2026-11-18 09:08:25', '2026-11-29 08:32:25'),
(290, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Trouser Topper and Legger Press\",\"description\":\"\"}', NULL, '2026-11-18 09:08:50', '2026-11-18 09:08:50'),
(291, 'product_categories.element', '{\"parent_id\":\"281\",\"title\":\"Pants Form Finisher\",\"description\":\"\"}', NULL, '2026-11-18 09:09:08', '2026-11-18 09:09:08'),
(292, 'product_categories.element', '{\"parent_id\":\"\",\"title\":\"Special Equipment\",\"description\":\"\"}', NULL, '2026-11-18 09:16:55', '2026-11-29 08:32:25'),
(293, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Snap Button Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:20:49', '2026-11-18 09:20:49'),
(294, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Thread Suction Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:21:03', '2026-11-18 09:21:03'),
(295, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Spot Cleaning Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:21:20', '2026-11-18 09:21:20'),
(296, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Thread Winder Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:21:34', '2026-11-18 09:21:34'),
(297, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Puller & Metering Device\",\"description\":\"\"}', NULL, '2026-11-18 09:22:24', '2026-11-18 09:22:24'),
(298, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Trousers Turning Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:22:38', '2026-11-18 09:22:38'),
(299, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Core Inserting Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:22:56', '2026-11-18 09:22:56'),
(300, 'product_categories.element', '{\"parent_id\":\"292\",\"title\":\"Core Inserting Machine Polypropylene Strapping Machine\",\"description\":\"\"}', NULL, '2026-11-18 09:23:14', '2026-11-18 09:23:14'),
(301, 'products.element', '{\"category_ids\":[\"237\"],\"origin_id\":\"200\",\"product_type\":\"PATTERN CUTTER MACHINE\",\"name\":\"SINAJET FLATBED PATTERN CUTTER MACHINE\",\"description\":\"The SINAJET Pattern Cutter is an advanced digital cutting solution designed for the garment and apparel industry. It provides accurate, efficient and reliable cutting of garment patterns, making it an ideal choice for garment factories, sample rooms and CAD departments.\\n\\nCompatible with garment CAD systems, the machine helps convert digital pattern designs into precise physical patterns and cutting templates. Its high-precision cutting technology supports smooth cutting lines, consistent pattern accuracy and improved productivity.\\n\\nThe SINAJET Pattern Cutter is suitable for cutting pattern paper, cardboard and selected template materials, depending on the machine model and configuration. It helps reduce manual cutting work, minimize material waste and streamline the pattern preparation process.\",\"features\":\"- High-Precision Digital Pattern Cutting\\n- Accurate and Consistent Cutting Quality\\n- CAD Pattern File Compatibility\\n- Fast and Efficient Pattern Preparation\\n- Smooth and Clean Cutting Performance\\n- Reduced Manual Labor and Processing Time\\n- Improved Pattern Accuracy and Repeatability\\n- Ideal for Garment CAD Departments and Sample Rooms\\n- Supports Paper Pattern and Template Cutting*\",\"details\":\"<br>\",\"link_type\":\"company_url\",\"company_url\":\"https:\\/\\/www.sinajet.net\",\"button_text\":\"Visit Site\",\"catalog\":\"products_6b06541f7241f5.52390803.pdf\"}', NULL, '2026-11-25 03:21:03', '2026-11-30 04:53:13'),
(302, 'products.element', '{\"category_ids\":[\"232\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Plotter \\/ High-Speed Plotter\",\"name\":\"High Speed inkjet Plotter Machine\",\"description\":\"Jinghui  High Speed Plotter is a high-performance garment CAD plotting solution designed for garment factories, apparel manufacturers and CAD departments. It delivers fast and accurate garment pattern plotting with automatic paper cutting after plotting each marker.\\n\\nFeaturing multiple print head configurations, the Jing Hui X6 offers plotting speeds of up to 160 square meters per hour. Available in different plotting widths from 115 cm to 245 cm, it supports various garment production requirements.\\n\\nThe machine is compatible with various CAD software and supports HPGL file format. Its network connectivity, precision paper feeding system and aluminum alloy structure provide efficient operation, stable performance and reliable plotting quality.\\n\\nThe Jinghui  is an ideal solution for improving pattern plotting productivity and streamlining garment CAD operations.\",\"features\":\"- High-Speed Garment CAD Plotting\\n- Automatic Paper Cutting After Plotting\\n- Plotting Speed Up to 160 m\\u00b2\\/Hour\\n- Multiple Print Head Configurations: 2, 3 and 4 Heads\\n- Plotting Width Available from 115 cm to 245 cm\\n- Compatible with Various CAD Software\\n- HPGL File Format Support\\n- High-Precision Paper Feeding System\\n- Clear, Smooth and Adjustable Line Thickness\\n- Automatic Print Head Cleaning\\n- Network Connectivity\\n- Multiple Computers Can Print to One Plotter\\n- One Computer Can Control Multiple Plotters\\n- High-Power Paper Feeding Motor\\n- Supports Large Paper Rolls\\n- Aluminum Alloy Machine Structure\\n- Front Paper Loading System\\n- Take-Up or Drop-on-Floor Plotting Options\",\"details\":\"<h2><strong>Key specifications from the catalog<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>Catalog details<\\/p><\\/th><\\/tr><tr><td><p>Model<\\/p><\\/td><td><p>Jing Hui X6<\\/p><\\/td><\\/tr><tr><td><p>Plotting speed<\\/p><\\/td><td><p>90 \\/ 125 \\/ 160 m\\u00b2 per hour<\\/p><\\/td><\\/tr><tr><td><p>Print head<\\/p><\\/td><td><p>HP45 ink cartridge<\\/p><\\/td><\\/tr><tr><td><p>Resolution<\\/p><\\/td><td><p>150\\u2013600 DPI<\\/p><\\/td><\\/tr><tr><td><p>Plotting width<\\/p><\\/td><td><p>115\\u2013245 cm, depending on model<\\/p><\\/td><\\/tr><tr><td><p>Maximum paper roll diameter<\\/p><\\/td><td><p>28 cm<\\/p><\\/td><\\/tr><tr><td><p>Paper<\\/p><\\/td><td><p>White plotter paper 40\\u201380 gsm; kraft paper 80\\u2013250 gsm<\\/p><\\/td><\\/tr><tr><td><p>Interface<\\/p><\\/td><td><p>Network<\\/p><\\/td><\\/tr><tr><td><p>Power supply<\\/p><\\/td><td><p>220 V \\/ 50 Hz<\\/p><\\/td><\\/tr><tr><td><p>Cutting<\\/p><\\/td><td><p>Automatic cutting after one marker is plotted<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"detail\",\"company_url\":\"\",\"button_text\":\"Visit Site\",\"catalog\":\"products_6b065a755b6e32.56105366.pdf\"}', NULL, '2026-11-25 03:48:05', '2026-11-25 03:48:05'),
(303, 'products.element', '{\"category_ids\":[\"233\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Inkjet Plotter\",\"name\":\"High Speed inkjet Plotter Machine\",\"description\":\"JINDEX  Inkjet plotter is an advanced garment CAD solution that combines high-precision pattern plotting and knife cutting in one machine. Designed for garment factories, apparel manufacturers and CAD departments, it offers efficient and accurate pattern processing to support modern garment production.\\n\\nThe machine supports continuous plotting and cutting of roll paper and board paper, making it suitable for garment patterns, templates and pattern-making applications. With a maximum knife cutting speed of 900 mm\\/s and plotting speeds of up to 100 square meters per hour in standard configurations, it helps improve productivity and reduce manual pattern preparation time.\\n\\nFeaturing an integrated control board, LCD display, automatic paper feeding system and LAN connectivity, the UPC Inkjet Cutter provides convenient operation and reliable performance. Its advanced roller structure supports continuous cutting and plotting with high accuracy.\\n\\nCompatible with various garment CAD software, the JINDEX UPC 2-in-1 Inkjet Cutter is an ideal solution for garment CAD departments seeking an efficient, versatile and space-saving plotting and cutting system.\",\"features\":\"-  Inkjet Plotting \\n- High-Precision Garment Pattern Plotting\\n- Plotting Speed: Up to 160 m\\u00b2\\/Hour*\\n- Supports Continuous Plotting \\n- Compatible with Roll Paper\\n- Supports Paper and Board Materials from 40-80\\n- Automatic Paper Feeding System\\n- Optional Second Paper Feeding System\\n- Integrated Motherboard and Advanced Control System\\n- Large LCD Display for Status and Position Monitoring\\n- Adjustable Cutting Pressure and Ink Output\\n- High-Accuracy Roller Structure\\n- LAN Network Connectivity\\n- Multi-Plotter Network Control\\n- Supports Multiple Computers and Plotters\\n- Compatible with Various Garment CAD Software\\n- HP45A\\/B Ink Cartridge System\\n- High-Precision Closed-Loop Motor Control\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>Details<\\/p><\\/th><\\/tr><tr><td><p>Carriage type<\\/p><\\/td><td><p>HP45A\\/B<\\/p><\\/td><\\/tr><tr><td><p>Resolution<\\/p><\\/td><td><p>300\\u2013600 DPI<\\/p><\\/td><\\/tr><tr><td><p>Maximum plotting speed<\\/p><\\/td><td><p>160 m\\u00b2\\/Hour*<\\/p><\\/td><\\/tr><tr><td><p>Carriage number<\\/p><\\/td><td><p>4 HP45 cartridges<\\/p><\\/td><\\/tr><tr><td><p>Maximum cutting length<\\/p><\\/td><td><p>\\u00a0continuous<\\/p><\\/td><\\/tr><tr><td><p>Paper\\/material weight<\\/p><\\/td><td><p>40\\u201380 gsm<\\/p><\\/td><\\/tr><tr><td><p>Interface<\\/p><\\/td><td><p>LAN<\\/p><\\/td><\\/tr><tr><td><p>Electrical power<\\/p><\\/td><td><p>Less than 300 W<\\/p><\\/td><\\/tr><tr><td><p>Voltage<\\/p><\\/td><td><p>110\\u2013260 V AC<\\/p><\\/td><\\/tr><tr><td><p>Frequency<\\/p><\\/td><td><p>47\\u201366 Hz<\\/p><\\/td><\\/tr><tr><td><p>Software<\\/p><\\/td><td><p>PC terminal and server host software<\\/p><\\/td><\\/tr><tr><td><p>CAD compatibility<\\/p><\\/td><td><p>Gerber, Lectra, Vetigraph, PAD, Assyst, Docad, Optitex, StyleCAD, Toray and Tuka<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"detail\",\"company_url\":\"\",\"button_text\":\"Visit Site\",\"image\":\"6b066cb7982391795583159.jpg\",\"catalog\":\"products_6b066cb7b03e61.93476609.pdf\"}', NULL, '2026-11-25 04:38:49', '2026-11-25 05:05:59'),
(304, 'products.element', '{\"category_ids\":[\"234\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Inkjet Plotter Machine\",\"name\":\"SINAJET POPJET HP45 Four Head Inkjet Plotter\",\"description\":\"The SINAJET POPJET HP45 Four Head Inkjet Plotter is a high-performance garment CAD plotting solution designed for garment factories, apparel manufacturers and pattern-making departments.\\n\\nEquipped with four HP45 inkjet print heads and a 600 DPI plotting resolution, the machine delivers accurate and clear garment pattern output. Its closed-loop servo control system ensures controlled movement in both length and width directions for reliable plotting performance.\\n\\nAvailable with maximum plotting widths of 160 cm, 180 cm and 200 cm, the POPJET HP45 supports different garment production requirements. With USB and LAN connectivity, it provides convenient integration into garment CAD working environments.\\n\\nThe SINAJET POPJET HP45 is an efficient solution for garment pattern plotting, helping improve CAD department productivity and pattern preparation accuracy.\",\"features\":\"- Four HP45 Inkjet Print Heads\\n- High-Resolution 600 DPI Plotting\\n- Closed-Loop Servo Control System\\n- Accurate Length and Width Direction Control\\n- Maximum Plotting Width: 160 \\/ 180 \\/ 200 cm\\n- Plotting Speed: Up to 120 m\\u00b2\\/Hour*\\n- Supports 40\\u2013250 gsm Plotting Paper\\n- USB and LAN Connectivity\\n- Compatible with Windows-Based Plotting Software\\n- Suitable for Garment CAD Departments and Pattern-Making Applications\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>Catalog details<\\/p><\\/th><\\/tr><tr><td><p>Brand<\\/p><\\/td><td><p>SINAJET<\\/p><\\/td><\\/tr><tr><td><p>Series<\\/p><\\/td><td><p>POPJET<\\/p><\\/td><\\/tr><tr><td><p>Model<\\/p><\\/td><td><p>HP45 Four Head<\\/p><\\/td><\\/tr><tr><td><p>Print head<\\/p><\\/td><td><p>HP45, four-head configuration<\\/p><\\/td><\\/tr><tr><td><p>Resolution<\\/p><\\/td><td><p>600 DPI<\\/p><\\/td><\\/tr><tr><td><p>Maximum plotting width<\\/p><\\/td><td><p>160 \\/ 180 \\/ 200 cm<\\/p><\\/td><\\/tr><tr><td><p>Plotting speed<\\/p><\\/td><td><p>Catalog indicates up to 120 m\\u00b2\\/hour*<\\/p><\\/td><\\/tr><tr><td><p>Paper type<\\/p><\\/td><td><p>40\\u2013250 gsm plotting paper<\\/p><\\/td><\\/tr><tr><td><p>Interface<\\/p><\\/td><td><p>USB &amp; LAN<\\/p><\\/td><\\/tr><tr><td><p>Control system<\\/p><\\/td><td><p>Closed-loop servo control<\\/p><\\/td><\\/tr><tr><td><p>Working voltage<\\/p><\\/td><td><p>86\\u2013264 V<\\/p><\\/td><\\/tr><tr><td><p>Software compatibility<\\/p><\\/td><td><p>Windows 98, 2000, NT, XP, Windows 7, Windows 8<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"company_url\",\"company_url\":\"https:\\/\\/www.sinajet.net\",\"button_text\":\"Visit Site\",\"image\":\"6b06ad9c169e41795599772.png\",\"catalog\":\"products_6b06ad9c55c9f9.90246881.pdf\"}', NULL, '2026-11-25 09:42:52', '2026-11-30 04:53:13'),
(305, 'products.element', '{\"category_ids\":[\"235\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Inkjet Plotter Machine\",\"name\":\"New Power  Ultra-Wide Inkjet Plotter\",\"description\":\"The ATPJET S Series Ultra-Wide Inkjet Plotter is a high-speed, high-resolution plotting solution designed for garment CAD departments and apparel manufacturers. Featuring advanced inkjet technology and support for up to four HP45 inkjet cartridges, it delivers accurate and efficient garment pattern plotting.\\n\\nWith a maximum resolution of 600 \\u00d7 600 DPI and plotting speeds ranging from 94.6 m\\u00b2\\/hour with two cartridges to 176.1 m\\u00b2\\/hour with four cartridges, the ATPJET S Series is designed to improve pattern plotting productivity.\\n\\nThe machine features automatic cartridge cleaning, automatic cartridge and ink level inspection, an encoder strip for improved plotting accuracy, and flexible paper take-up options. Its robust design supports continuous plotting operation, making it suitable for demanding garment production environments.\\n\\nThe ATPJET S Series is an ideal solution for garment factories seeking high-speed, precise and reliable CAD pattern plotting.\",\"features\":\"- Ultra-Wide Garment CAD Inkjet Plotting\\n- High Resolution up to 600 \\u00d7 600 DPI\\n- Supports 2 to 4 HP45 Inkjet Cartridges\\n- High-Speed Plotting up to 176.1 m\\u00b2\\/Hour*\\n- Automatic Cartridge and Ink Level Inspection\\n- Automatic Cartridge Cleaning\\n- Encoder Strip for Improved Plotting Accuracy\\n- Two Paper Take-Up Options: Floor Take-Up and Take-Up Bar\\n- Upgradeable from 2 Cartridges to 4 Cartridges\\n- Non-Sensitive Cartridge Technology\\n- Designed for 24-Hour Continuous Plotting Operation*\\n- Suitable for Garment CAD Departments and Apparel Manufacturers\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>Catalog details<\\/p><\\/th><\\/tr><tr><td><p>Brand<\\/p><\\/td><td><p>ATPJET<\\/p><\\/td><\\/tr><tr><td><p>Series<\\/p><\\/td><td><p>S Series<\\/p><\\/td><\\/tr><tr><td><p>Machine type<\\/p><\\/td><td><p>Ultra-Wide Inkjet Plotter<\\/p><\\/td><\\/tr><tr><td><p>Print head \\/ cartridge<\\/p><\\/td><td><p>HP45 inkjet cartridge<\\/p><\\/td><\\/tr><tr><td><p>Cartridge quantity<\\/p><\\/td><td><p>2 to 4 cartridges<\\/p><\\/td><\\/tr><tr><td><p>Resolution<\\/p><\\/td><td><p>600 \\u00d7 600 DPI<\\/p><\\/td><\\/tr><tr><td><p>Plotting speed (2 cartridges)<\\/p><\\/td><td><p>94.6 m\\u00b2\\/hour<\\/p><\\/td><\\/tr><tr><td><p>Plotting speed (4 cartridges)<\\/p><\\/td><td><p>176.1 m\\u00b2\\/hour<\\/p><\\/td><\\/tr><tr><td><p>Cartridge upgrade<\\/p><\\/td><td><p>2 cartridges to 4 cartridges<\\/p><\\/td><\\/tr><tr><td><p>Paper take-up<\\/p><\\/td><td><p>Floor take-up \\/ take-up bar<\\/p><\\/td><\\/tr><tr><td><p>Cartridge cleaning<\\/p><\\/td><td><p>Automatic<\\/p><\\/td><\\/tr><tr><td><p>Cartridge inspection<\\/p><\\/td><td><p>Automatic<\\/p><\\/td><\\/tr><tr><td><p>Ink level inspection<\\/p><\\/td><td><p>Automatic<\\/p><\\/td><\\/tr><tr><td><p>Accuracy system<\\/p><\\/td><td><p>Encoder strip<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"detail\",\"company_url\":\"\",\"button_text\":\"Visit Site\",\"image\":\"6b06b65c2559a1795602012.png\"}', NULL, '2026-11-25 10:20:12', '2026-11-25 10:20:12'),
(306, 'products.element', '{\"category_ids\":[\"237\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Inkjet Pattern Cutter Machine\",\"name\":\"SINAJET Pattern Cutter Machine\",\"description\":\"The SINAJET Pattern Cutter Machine is a precision cutting solution designed for garment CAD departments, apparel manufacturers and pattern-making facilities.\\n\\nThe machine is designed to cut garment patterns and templates from digital CAD files, helping improve cutting accuracy, consistency and efficiency in pattern preparation.\\n\\nBy reducing manual pattern cutting work, the SINAJET Pattern Cutter supports streamlined CAD operations and helps garment manufacturers achieve reliable pattern quality for sample development and production preparation.\\n\\nIt is an ideal solution for garment factories seeking to improve pattern-making productivity and accuracy.\",\"features\":\"- Precision Garment Pattern Cutting\\n- Designed for CAD Pattern-Making Applications\\n- Accurate and Consistent Cutting Performance\\n- Supports Efficient Pattern Preparation\\n- Helps Reduce Manual Cutting Work\\n- Suitable for Garment CAD Departments\\n- Ideal for Sample Rooms and Apparel Manufacturers\\n- Supports Garment Pattern and Template Cutting\",\"details\":\"<br>\",\"link_type\":\"company_url\",\"company_url\":\"https:\\/\\/www.sinajet.net\",\"button_text\":\"Visit Site\",\"image\":\"6b06c677e889d1795606135.png\",\"catalog\":\"products_6b06c6785920f4.15431329.pdf\"}', NULL, '2026-11-25 11:28:55', '2026-11-30 04:53:13'),
(307, 'products.element', '{\"category_ids\":[\"238\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Flatbed Inkjet Cutter Plotter\",\"name\":\"ATPJET FC Series High-Speed Flatbed Inkjet Cutter Plotter\",\"description\":\"The ATPJET FC Series High-Speed Flatbed Inkjet Cutter Plotter is an advanced garment CAD solution that combines inkjet plotting and knife cutting in one machine. Designed for garment factories, apparel manufacturers and pattern-making departments, it provides an efficient solution for garment pattern plotting and cutting.\\n\\nFeaturing a flatbed cutting structure and a continuous vacuum system, the ATPJET FC Series helps maintain stable material positioning during cutting. Its dust-proof cutting structure, automatic cartridge cleaning and cartridge inspection system support convenient operation and maintenance.\\n\\nThe machine is designed to deliver accurate cutting and high-quality plotting, with the ability to process hard materials. Available working sizes include 120 \\u00d7 90 cm and 120 \\u00d7 150 cm, according to the catalog.\\n\\nThe ATPJET FC Series is an ideal solution for garment CAD departments seeking a versatile flatbed machine for pattern plotting and cutting.\",\"features\":\"- 2-in-1 Inkjet Plotting and Knife Cutting\\n- High-Speed Flatbed Inkjet Cutter Plotter\\n- Cartridge and Ink Level Automatic Inspection\\n- Encoder Strip for Improved Accuracy\\n- Dust-Proof Cutting Structure\\n- Easy Knife Changing and Maintenance\\n- Continuous Vacuum System for Stable Material Holding\\n- Automatic Inkjet Cartridge Cleaning\\n- High Cutting Accuracy and Plotting Quality\\n- Supports Cutting of Hard Materials\\n- Designed for 24-Hour Non-Stop Plotting and Cutting*\\n- Optional Panasonic Motor System\\n- Imported Axis Parts\\n- Flatbed Design for Efficient Pattern Processing\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>Catalog details<\\/p><\\/th><\\/tr><tr><td><p>Brand<\\/p><\\/td><td><p>ATPJET<\\/p><\\/td><\\/tr><tr><td><p>Series<\\/p><\\/td><td><p>FC Series<\\/p><\\/td><\\/tr><tr><td><p>Machine type<\\/p><\\/td><td><p>Flatbed Inkjet Cutter Plotter<\\/p><\\/td><\\/tr><tr><td><p>Working size options<\\/p><\\/td><td><p>120 \\u00d7 90 cm \\/ 120 \\u00d7 150 cm<\\/p><\\/td><\\/tr><tr><td><p>Functions<\\/p><\\/td><td><p>Inkjet plotting and knife cutting<\\/p><\\/td><\\/tr><tr><td><p>Cartridge inspection<\\/p><\\/td><td><p>Automatic<\\/p><\\/td><\\/tr><tr><td><p>Ink level inspection<\\/p><\\/td><td><p>Automatic<\\/p><\\/td><\\/tr><tr><td><p>Cartridge cleaning<\\/p><\\/td><td><p>Automatic<\\/p><\\/td><\\/tr><tr><td><p>Accuracy system<\\/p><\\/td><td><p>Encoder strip<\\/p><\\/td><\\/tr><tr><td><p>Cutting structure<\\/p><\\/td><td><p>Dust-proof<\\/p><\\/td><\\/tr><tr><td><p>Vacuum system<\\/p><\\/td><td><p>Continuous vacuum supply<\\/p><\\/td><\\/tr><tr><td><p>Motor system<\\/p><\\/td><td><p>Panasonic motor, optional<\\/p><\\/td><\\/tr><tr><td><p>Axis parts<\\/p><\\/td><td><p>Imported<\\/p><\\/td><\\/tr><tr><td><p>Material capability<\\/p><\\/td><td><p>Includes hard material cutting<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"company_url\",\"company_url\":\"https:\\/\\/www.sinajet.net\",\"button_text\":\"Visit Site\",\"image\":\"6b06c7e11914e1795606497.png\",\"catalog\":\"products_6b06c7e140b061.53856652.pdf\"}', NULL, '2026-11-25 11:34:57', '2026-11-25 11:34:57'),
(308, 'products.element', '{\"category_ids\":[\"239\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Flatbed Pattern Cutter\",\"name\":\"RIGHT RT Series Flatbed Pattern Cutter\",\"description\":\"The RIGHT RT Series Flatbed Pattern Cutter is a versatile garment CAD cutting solution designed for garment factories, apparel manufacturers and pattern-making departments.\\n\\nFeaturing a flatbed cutting structure with a continuous feeding system, the machine supports cutting of single craft paper and roll paper without limitation on cutting length. Its multifunctional design enables both marker cutting and plotting on paper of different thicknesses.\\n\\nEquipped with an HP11 double-head printing system and an independent cutting system, the RT Series provides efficient pattern plotting and cutting performance. The rolling paper feeding system helps maintain high feeding precision, while the double feeding system allows convenient switching between different materials.\\n\\nWith a maximum cutting speed of 1000 mm\\/sec and support for standard HPGL, HPGL2 and PLT CAD files, the RIGHT RT Series is an ideal solution for efficient garment pattern preparation.\",\"features\":\"- Flatbed Garment CAD Pattern Cutter\\n- Continuous Paper Feeding System\\n- Combined Plotting and Cutting Functions\\n- HP11 Double-Head Printing System\\n- Independent Cutting System\\n- Rolling Paper Feeding for High Precision\\n- Double Feeding System for Different Materials\\n- Maximum Cutting Speed of 1000 mm\\/sec\\n- Supports Craft Paper and Roll Paper\\n- Supports Paper from 50\\u2013600 gsm\\n- Supports HPGL, HPGL2 and PLT CAD File Formats\\n- USB 2.0 and LAN Interface\\n- Emergency Stop Switch\\n- Easy Knife Changing and Maintenance\\n- Suitable for Garment Pattern Plotting and Cutting\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>RT-1605<\\/p><\\/th><th><p>RT-1305<\\/p><\\/th><\\/tr><tr><td><p>Maximum feed paper width<\\/p><\\/td><td><p>165 cm<\\/p><\\/td><td><p>135 cm<\\/p><\\/td><\\/tr><tr><td><p>Maximum cutting width<\\/p><\\/td><td><p>160 cm<\\/p><\\/td><td><p>120 cm<\\/p><\\/td><\\/tr><tr><td><p>Section length<\\/p><\\/td><td><p>50 cm<\\/p><\\/td><td><p>50 cm<\\/p><\\/td><\\/tr><tr><td><p>Paper weight<\\/p><\\/td><td><p>50\\u2013600 gsm<\\/p><\\/td><td><p>50\\u2013600 gsm<\\/p><\\/td><\\/tr><tr><td><p>Maximum cutting speed<\\/p><\\/td><td><p>1000 mm\\/sec<\\/p><\\/td><td><p>1000 mm\\/sec<\\/p><\\/td><\\/tr><tr><td><p>Blade<\\/p><\\/td><td><p>Carbide knife<\\/p><\\/td><td><p>Carbide knife<\\/p><\\/td><\\/tr><tr><td><p>Printing system<\\/p><\\/td><td><p>HP11 continuous ink supply system \\/ HP45<\\/p><\\/td><td><p>HP11 continuous ink supply system \\/ HP45<\\/p><\\/td><\\/tr><tr><td><p>Interface<\\/p><\\/td><td><p>USB 2.0 \\/ LAN<\\/p><\\/td><td><p>USB 2.0 \\/ LAN<\\/p><\\/td><\\/tr><tr><td><p>Driver<\\/p><\\/td><td><p>Stepper<\\/p><\\/td><td><p>Stepper<\\/p><\\/td><\\/tr><tr><td><p>File format<\\/p><\\/td><td><p>HPGL \\/ HPGL2 \\/ PLT<\\/p><\\/td><td><p>HPGL \\/ HPGL2 \\/ PLT<\\/p><\\/td><\\/tr><tr><td><p>Power<\\/p><\\/td><td><p>1200 W<\\/p><\\/td><td><p>1200 W<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"detail\",\"company_url\":\"\",\"button_text\":\"-\",\"image\":\"6b06c8eceaba21795606764.jpg\",\"catalog\":\"products_6b06c8ed09eb66.20274611.pdf\"}', NULL, '2026-11-25 11:39:24', '2026-11-25 11:39:25'),
(309, 'products.element', '{\"category_ids\":[\"240\"],\"origin_id\":\"200\",\"product_type\":\"Garment CAD Flatbed Inkjet Cutting Plotter\",\"name\":\"Flatbed Inkjet and Cutting Plotter\",\"description\":\"The Auritech Flatbed Inkjet and Cutting Plotter is a multifunctional CAD pattern-making solution designed for garment, bag, footwear and apparel-related industries.\\n\\nCombining inkjet printing and knife cutting in one machine, the ST Series enables efficient plotting and cutting of garment patterns and cardboard templates. Its vacuum adsorption system holds materials securely on the working surface, supporting stable and accurate processing.\\n\\nEquipped with an HP45 ink cartridge system, LCD touch control panel and high-speed cutting mechanism, the machine delivers reliable performance for garment CAD departments and sample-making operations.\\n\\nAvailable in two working area configurations, ST-9015FPQ and ST-1215FPQ, the SMIITE ST Series supports different pattern preparation requirements. It is compatible with standard HPGL, PLT and DXF CAD file formats and can connect with various garment CAD software systems.\",\"features\":\"- Flatbed Inkjet Printing and Knife Cutting\\n- Suitable for Garment, Bag and Footwear Industries\\n- Vacuum Adsorption Material Fixing System\\n- HP45 Ink Cartridge System\\n- Plotting Speed up to 60 m\\u00b2\\/hour\\n- Cutting Speed up to 1200 mm\\/sec\\n- LCD Touch Control Panel\\n- Supports HPGL, PLT and DXF CAD File Formats\\n- Network, Serial and USB Data Interfaces\\n- Supports Cardboard, Kraft Paper and CAD Pattern Materials\\n- High-Precision Cutting with 0.0254 mm\\/step Resolution\\n- Available in Two Working Area Configurations\\n- Designed for Efficient CAD Pattern Preparation\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>ST-9015FPQ<\\/p><\\/th><th><p>ST-1215FPQ<\\/p><\\/th><\\/tr><tr><td><p>Model<\\/p><\\/td><td><p>ST-9015FPQ<\\/p><\\/td><td><p>ST-1215FPQ<\\/p><\\/td><\\/tr><tr><td><p>Maximum working area<\\/p><\\/td><td><p>1500 \\u00d7 900 mm<\\/p><\\/td><td><p>1500 \\u00d7 1200 mm<\\/p><\\/td><\\/tr><tr><td><p>Maximum plotting speed<\\/p><\\/td><td><p>60 m\\u00b2\\/hour<\\/p><\\/td><td><p>60 m\\u00b2\\/hour<\\/p><\\/td><\\/tr><tr><td><p>Maximum cutting speed<\\/p><\\/td><td><p>1200 mm\\/sec<\\/p><\\/td><td><p>1200 mm\\/sec<\\/p><\\/td><\\/tr><tr><td><p>Cutting material weight<\\/p><\\/td><td><p>60\\u2013500 g\\/m\\u00b2<\\/p><\\/td><td><p>60\\u2013500 g\\/m\\u00b2<\\/p><\\/td><\\/tr><tr><td><p>Ink cartridge<\\/p><\\/td><td><p>HP45<\\/p><\\/td><td><p>HP45<\\/p><\\/td><\\/tr><tr><td><p>Material fixing system<\\/p><\\/td><td><p>Vacuum adsorption<\\/p><\\/td><td><p>Vacuum adsorption<\\/p><\\/td><\\/tr><tr><td><p>Software resolution<\\/p><\\/td><td><p>0.0254 mm\\/step<\\/p><\\/td><td><p>0.0254 mm\\/step<\\/p><\\/td><\\/tr><tr><td><p>Data interface<\\/p><\\/td><td><p>Network \\/ RS232 \\/ USB<\\/p><\\/td><td><p>Network \\/ RS232 \\/ USB<\\/p><\\/td><\\/tr><tr><td><p>File format<\\/p><\\/td><td><p>HPGL \\/ PLT \\/ DXF<\\/p><\\/td><td><p>HPGL \\/ PLT \\/ DXF<\\/p><\\/td><\\/tr><tr><td><p>Display<\\/p><\\/td><td><p>LCD touch panel<\\/p><\\/td><td><p>LCD touch panel<\\/p><\\/td><\\/tr><tr><td><p>Working voltage<\\/p><\\/td><td><p>AC 220 V \\u00b110%<\\/p><\\/td><td><p>AC 220 V \\u00b110%<\\/p><\\/td><\\/tr><tr><td><p>Frequency<\\/p><\\/td><td><p>50 Hz<\\/p><\\/td><td><p>50 Hz<\\/p><\\/td><\\/tr><tr><td><p>Power<\\/p><\\/td><td><p>2 kW<\\/p><\\/td><td><p>2 kW<\\/p><\\/td><\\/tr><tr><td><p>Machine dimensions<\\/p><\\/td><td><p>2020 \\u00d7 1420 \\u00d7 980 mm<\\/p><\\/td><td><p>2020 \\u00d7 1720 \\u00d7 980 mm<\\/p><\\/td><\\/tr><tr><td><p>Packing dimensions<\\/p><\\/td><td><p>2100 \\u00d7 1520 \\u00d7 1150 mm<\\/p><\\/td><td><p>2100 \\u00d7 1820 \\u00d7 1150 mm<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"detail\",\"company_url\":\"\",\"button_text\":\"-\",\"image\":\"6b06ce5c15f9f1795608156.jpg\"}', NULL, '2026-11-25 12:02:36', '2026-11-25 12:02:36'),
(310, 'products.element', '{\"category_ids\":[\"263\"],\"origin_id\":\"200\",\"product_type\":\"Auto Feeding Flatbed Inkjet Cutting Machine\",\"name\":\"Han-Bond Auto Feeding Flatbed Cutter Machine\",\"description\":\"The Han-Bond Auto Feeding Flatbed Cutter Machine is an advanced CAD cutting solution designed for garment manufacturers, apparel industries and pattern-making departments.\\n\\nFeaturing a continuous automatic feeding system, the machine supports efficient cutting of roll materials and sheet materials. Its flatbed design provides stable material handling and accurate cutting performance for garment patterns, kraft paper, computer paper, plastic board, white cardboard and other fiber-based materials.\\n\\nEquipped with an Epson 380 inkjet system, servo drive technology and a high-precision cutting mechanism, the machine combines inkjet plotting and automatic knife cutting in one integrated solution.\\n\\nThe AutoFeed system helps improve productivity by reducing manual material handling and supporting continuous cutting operations. It is an ideal solution for garment CAD departments seeking efficient, accurate and reliable pattern cutting.\",\"features\":\"- Continuous Automatic Material Feeding\\n- Flatbed Inkjet Plotting and Cutting System\\n- Epson 380 Inkjet Technology\\n- Servo Drive System\\n- High-Speed Cutting up to 150 cm\\/sec\\n- Inkjet Plotting Speed up to 98 m\\u00b2\\/hour\\n- Japanese OEM Cutting Blade\\n- Supports Cutting Thickness of 60\\u2013600 gsm\\n- Suitable for Kraft Paper, Computer Paper, Plastic Board and White Cardboard\\n- Intelligent Automatic File Identification and Optimization\\n- Stable and Smooth Cutting Performance\\n- Large-Capacity Ink Cartridge with Piezoelectric Nozzle\\n- LAN Connectivity\\n- Designed for Efficient Garment CAD Pattern Preparation\",\"details\":\"<h2><strong>Technical specifications<\\/strong><\\/h2><div><table><tbody><tr><th><p>Specification<\\/p><\\/th><th><p>HB-1512R<\\/p><\\/th><th><p>HB-1616R<\\/p><\\/th><\\/tr><tr><td><p>Model<\\/p><\\/td><td><p>HB-1512R<\\/p><\\/td><td><p>HB-1616R<\\/p><\\/td><\\/tr><tr><td><p>Feeding system<\\/p><\\/td><td><p>Continuous feeding<\\/p><\\/td><td><p>Continuous feeding<\\/p><\\/td><\\/tr><tr><td><p>Inkjet technology<\\/p><\\/td><td><p>Epson 380<\\/p><\\/td><td><p>Epson 380<\\/p><\\/td><\\/tr><tr><td><p>Resolution<\\/p><\\/td><td><p>720 \\/ 360 DPI<\\/p><\\/td><td><p>720 \\/ 360 DPI<\\/p><\\/td><\\/tr><tr><td><p>Cutting thickness<\\/p><\\/td><td><p>60\\u2013600 gsm<\\/p><\\/td><td><p>60\\u2013600 gsm<\\/p><\\/td><\\/tr><tr><td><p>Maximum cutting area<\\/p><\\/td><td><p>1500 \\u00d7 1200 mm<\\/p><\\/td><td><p>1600 \\u00d7 1600 mm<\\/p><\\/td><\\/tr><tr><td><p>Drive system<\\/p><\\/td><td><p>Servo system<\\/p><\\/td><td><p>Servo system<\\/p><\\/td><\\/tr><tr><td><p>Maximum cutting speed<\\/p><\\/td><td><p>150 cm\\/sec<\\/p><\\/td><td><p>150 cm\\/sec<\\/p><\\/td><\\/tr><tr><td><p>Maximum inkjet speed<\\/p><\\/td><td><p>90 m\\u00b2\\/hour<\\/p><\\/td><td><p>98 m\\u00b2\\/hour<\\/p><\\/td><\\/tr><tr><td><p>File formats<\\/p><\\/td><td><p>PLT, DXF, CUT, NC, GBR<\\/p><\\/td><td><p>PLT, DXF, CUT, NC, GBR<\\/p><\\/td><\\/tr><tr><td><p>Pump power<\\/p><\\/td><td><p>1.5 kW<\\/p><\\/td><td><p>1.5 kW<\\/p><\\/td><\\/tr><tr><td><p>Interface<\\/p><\\/td><td><p>LAN<\\/p><\\/td><td><p>LAN<\\/p><\\/td><\\/tr><tr><td><p>Power supply<\\/p><\\/td><td><p>110\\/220 V \\u00b120%, 50\\u201360 Hz<\\/p><\\/td><td><p>110\\/220 V \\u00b120%, 50\\u201360 Hz<\\/p><\\/td><\\/tr><tr><td><p>Power<\\/p><\\/td><td><p>2 kW<\\/p><\\/td><td><p>2 kW<\\/p><\\/td><\\/tr><\\/tbody><\\/table><\\/div>\",\"link_type\":\"detail\",\"company_url\":\"\",\"button_text\":\"-\",\"image\":\"6b06cf93673001795608467.png\",\"catalog\":\"products_6b06cf938387a8.61057088.pdf\"}', NULL, '2026-11-25 12:07:47', '2026-11-25 12:07:47'),
(311, 'faq_section.content', '{\"kicker\":\"FAQ\",\"title\":\"Frequently asked questions\",\"description\":\"Short answers about our machines, services and how to reach us.\"}', NULL, '2026-12-01 09:02:30', '2026-12-01 09:02:30'),
(312, 'faq_section.element', '{\"question\":\"What does Tetra Technology Ltd. do?\",\"answer\":\"Tetra Technology Ltd. provides technology and automation solutions for the apparel and textile industries in Bangladesh, including CAD\\/CAM systems, plotters, cutting and spreading machines.\"}', NULL, '2026-12-01 09:02:30', '2026-12-01 09:02:30'),
(313, 'faq_section.element', '{\"question\":\"Do you provide installation and training?\",\"answer\":\"Yes. Our engineers set the equipment up on site, and we give operator and CAD\\/CAM training.\"}', NULL, '2026-12-01 09:02:30', '2026-12-01 09:02:30'),
(314, 'faq_section.element', '{\"question\":\"Do you offer after-sales service?\",\"answer\":\"Yes. We provide parts and service locally in Bangladesh.\"}', NULL, '2026-12-01 09:02:30', '2026-12-01 09:02:30');
INSERT INTO `frontends` (`id`, `data_keys`, `data_values`, `tempname`, `created_at`, `updated_at`) VALUES
(315, 'faq_section.element', '{\"question\":\"How can I get a price or quotation?\",\"answer\":\"Open the product you are interested in and use the \\\"Request a quotation\\\" form, or send us a message from the Contact page. Give a phone number or an email address so that we can reply.\"}', NULL, '2026-12-01 09:02:30', '2026-12-01 09:02:30'),
(316, 'faq_section.element', '{\"question\":\"Where are your offices?\",\"answer\":\"House # 7 (2-A), Road # 14\\/C, Sector # 4, Uttara, Dhaka-1230, Bangladesh\\nSouth Khulshi, Zakir Hosen Society, House # 19, Ground Floor, Road # 3, Chittagong\"}', NULL, '2026-12-01 09:02:30', '2026-12-01 09:02:30');

-- --------------------------------------------------------

--
-- Table structure for table `general_settings`
--

CREATE TABLE `general_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `site_name` varchar(40) DEFAULT NULL,
  `theme_color` varchar(16) NOT NULL DEFAULT '#3461ff',
  `theme_mode` varchar(12) NOT NULL DEFAULT 'light',
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `cur_text` varchar(40) DEFAULT NULL COMMENT 'currency text',
  `cur_sym` varchar(40) DEFAULT NULL COMMENT 'currency symbol',
  `email_from` varchar(40) DEFAULT NULL,
  `email_template` text DEFAULT NULL,
  `sms_body` varchar(255) DEFAULT NULL,
  `sms_from` varchar(255) DEFAULT NULL,
  `mail_config` text DEFAULT NULL COMMENT 'email configuration',
  `sms_config` text DEFAULT NULL,
  `global_shortcodes` text DEFAULT NULL,
  `ev` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'email verification, 0 - dont check, 1 - check',
  `en` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'email notification, 0 - dont send, 1 - send',
  `sv` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'mobile verication, 0 - dont check, 1 - check',
  `sn` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'sms notification, 0 - dont send, 1 - send',
  `force_ssl` tinyint(1) NOT NULL DEFAULT 0,
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT 0,
  `secure_password` tinyint(1) NOT NULL DEFAULT 0,
  `agree` tinyint(1) NOT NULL DEFAULT 0,
  `multi_language` tinyint(1) NOT NULL DEFAULT 1,
  `registration` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0: Off	, 1: On',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pf_rate` decimal(5,2) NOT NULL DEFAULT 8.00,
  `pf_employer_rate` decimal(5,2) NOT NULL DEFAULT 8.00,
  `pf_basis` varchar(12) NOT NULL DEFAULT 'basic',
  `pf_eligibility_months` smallint(5) UNSIGNED NOT NULL DEFAULT 12,
  `pf_profit_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `pf_employer_vesting_months` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `lead_email` varchar(500) DEFAULT NULL,
  `web_seo` longtext DEFAULT NULL,
  `stock_valuation_basis` enum('fifo','purchase_price') NOT NULL DEFAULT 'fifo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `general_settings`
--

INSERT INTO `general_settings` (`id`, `site_name`, `theme_color`, `theme_mode`, `address`, `phone`, `cur_text`, `cur_sym`, `email_from`, `email_template`, `sms_body`, `sms_from`, `mail_config`, `sms_config`, `global_shortcodes`, `ev`, `en`, `sv`, `sn`, `force_ssl`, `maintenance_mode`, `secure_password`, `agree`, `multi_language`, `registration`, `created_at`, `updated_at`, `pf_rate`, `pf_employer_rate`, `pf_basis`, `pf_eligibility_months`, `pf_profit_rate`, `pf_employer_vesting_months`, `lead_email`, `web_seo`, `stock_valuation_basis`) VALUES
(1, 'Tetra Technology Ltd.', '#3461ff', 'light', 'House # 7 (2-A), Road # 14/C, Sector # 4, Uttara, Dhaka-1230, Bangladesh', NULL, 'Bangladeshi Taka', 'BDT', NULL, '<div style=\"background:#f6f7fb;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;\"><div style=\"max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e3e6f0;border-radius:12px;overflow:hidden;\"><div style=\"background:#1e2a78;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:700;\">{{site_name}}</div><div style=\"padding:24px;color:#3a4160;font-size:15px;line-height:1.6;\"><p>Hello {{fullname}},</p>{{message}}</div><div style=\"border-top:1px solid #e3e6f0;padding:14px 24px;color:#8a91ac;font-size:12px;\">This is an automatic message from {{site_name}}. Please do not reply.</div></div></div>', 'hi {{fullname}} ({{username}}), {{message}}', 'Amlak', '{}', '{}', '{\n    \"site_name\":\"Name of your site\",\n    \"site_currency\":\"Currency of your site\",\n    \"currency_symbol\":\"Symbol of currency\"\n}', 1, 1, 0, 0, 1, 0, 0, 1, 1, 1, NULL, '2026-12-02 11:30:51', 8.00, 8.00, 'basic', 12, 0.00, 0, NULL, NULL, 'fifo');

-- --------------------------------------------------------

--
-- Table structure for table `histories`
--

CREATE TABLE `histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('sms','email') DEFAULT 'sms',
  `group_id` int(11) DEFAULT NULL,
  `subject` text DEFAULT NULL,
  `message` text DEFAULT NULL,
  `email` text DEFAULT NULL,
  `phone` text DEFAULT NULL,
  `code` varchar(255) DEFAULT NULL,
  `domain` int(11) DEFAULT NULL,
  `template_code` varchar(255) DEFAULT NULL,
  `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `attachment` text DEFAULT NULL,
  `sent_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `failed_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `entry_no` varchar(30) DEFAULT NULL,
  `date` date NOT NULL,
  `financial_year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_type` varchar(60) NOT NULL,
  `source_id` bigint(20) UNSIGNED DEFAULT NULL,
  `module_id` int(10) UNSIGNED DEFAULT NULL,
  `narration` varchar(255) DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('Posted','Reversed','Reversal') NOT NULL DEFAULT 'Posted',
  `reverses_entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total` decimal(20,2) NOT NULL DEFAULT 0.00,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journal_entries`
--



-- --------------------------------------------------------

--
-- Table structure for table `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `journal_entry_id` bigint(20) UNSIGNED NOT NULL,
  `ledger_account_id` bigint(20) UNSIGNED NOT NULL,
  `debit` decimal(20,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(20,2) NOT NULL DEFAULT 0.00,
  `party_type` varchar(20) DEFAULT NULL,
  `party_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `sort` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journal_lines`
--



-- --------------------------------------------------------

--
-- Table structure for table `languages`
--

CREATE TABLE `languages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(40) DEFAULT NULL,
  `code` varchar(40) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0: not default language, 1: default language',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `languages`
--

INSERT INTO `languages` (`id`, `name`, `code`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 'English', 'en', 1, '2020-07-06 03:47:55', '2022-04-09 03:47:04');

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `name`, `entry_id`, `edit_id`, `edit_at`, `deleted_id`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Short Leave', 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-03 10:11:38', '2024-03-03 10:11:38'),
(2, 'Medical Leave', 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-03 10:12:08', '2024-03-03 10:12:08'),
(3, 'Earn Leave', 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-03 10:12:18', '2024-03-03 10:12:18'),
(4, 'Casual Leave', 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-03 10:12:52', '2024-03-03 10:12:52');

-- --------------------------------------------------------

--
-- Table structure for table `ledger_accounts`
--

CREATE TABLE `ledger_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('Asset','Liability','Equity','Income','Expense') NOT NULL,
  `subtype` varchar(40) DEFAULT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_group` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `opening_balance` decimal(20,2) NOT NULL DEFAULT 0.00,
  `opening_date` date DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ledger_accounts`
--

INSERT INTO `ledger_accounts` (`id`, `code`, `name`, `type`, `subtype`, `parent_id`, `is_group`, `is_system`, `opening_balance`, `opening_date`, `note`, `status`, `entry_id`, `edit_id`, `edit_at`, `created_at`, `updated_at`) VALUES
(1, '1000', 'ASSETS', 'Asset', 'Current Asset', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(2, '1100', 'Current Assets', 'Asset', 'Current Asset', 1, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(3, '1110', 'Cash & Bank', 'Asset', 'Current Asset', 2, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(4, '1120', 'Accounts Receivable', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(5, '1130', 'Advance to Suppliers', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(6, '1140', 'Inventory', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(7, '1150', 'Advance Income Tax (AIT at source)', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(8, '1160', 'VAT Receivable (at source)', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(9, '1170', 'Employee Loans & Advances', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(10, '1180', 'Cash Advance to Staff', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(11, '1200', 'Fixed Assets', 'Asset', 'Fixed Asset', 1, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(12, '1210', 'Equipment', 'Asset', 'Fixed Asset', 11, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(13, '1220', 'Furniture & Fixtures', 'Asset', 'Fixed Asset', 11, 0, 0, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(14, '1230', 'Vehicle', 'Asset', 'Fixed Asset', 11, 0, 0, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(15, '1290', 'Accumulated Depreciation', 'Asset', 'Fixed Asset', 11, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(16, '2000', 'LIABILITIES', 'Liability', 'Current Liability', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(17, '2100', 'Current Liabilities', 'Liability', 'Current Liability', 16, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(18, '2110', 'Accounts Payable', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(19, '2120', 'Customer Advances', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(20, '2130', 'VAT Payable (on sales)', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(21, '2140', 'VAT Withheld from Suppliers', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(22, '2150', 'AIT Withheld from Suppliers', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(23, '2160', 'Salary Payable', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(24, '2170', 'Provident Fund Payable', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(25, '2180', 'Expenses Payable', 'Liability', 'Current Liability', 17, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(26, '2200', 'Long-term Liabilities', 'Liability', 'Long-term Liability', 16, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(27, '2210', 'Official Loans', 'Liability', 'Long-term Liability', 26, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(28, '2220', 'Customer Loans', 'Liability', 'Long-term Liability', 26, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(29, '3000', 'EQUITY', 'Equity', 'Equity', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(30, '3100', 'Owner\'s Capital', 'Equity', 'Equity', 29, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 18:53:05'),
(31, '3200', 'Drawings', 'Equity', 'Equity', 29, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(32, '3300', 'Retained Earnings', 'Equity', 'Equity', 29, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(33, '4000', 'INCOME', 'Income', 'Direct Income', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(34, '4100', 'Sales', 'Income', 'Direct Income', 33, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(35, '4200', 'Service Income', 'Income', 'Direct Income', 33, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(36, '4300', 'Other Income', 'Income', 'Other Income', 33, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(37, '4310', 'Discount Received', 'Income', 'Other Income', 36, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(38, '4320', 'Interest Income', 'Income', 'Other Income', 36, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(39, '4330', 'Stock Found (adjustment)', 'Income', 'Other Income', 36, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(40, '5000', 'COST OF GOODS SOLD', 'Expense', 'Cost of Goods Sold', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(41, '5100', 'Cost of Goods Sold', 'Expense', 'Cost of Goods Sold', 40, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(42, '5200', 'Purchase Transport', 'Expense', 'Cost of Goods Sold', 40, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(43, '6000', 'OPERATING EXPENSES', 'Expense', 'Operating Expense', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(44, '6100', 'Payroll', 'Expense', 'Operating Expense', 43, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(45, '6110', 'Salary & Wages', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(46, '6120', 'Festival Bonus', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(47, '6130', 'Provident Fund (company share)', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(48, '6140', 'Overtime Allowance', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(49, '6150', 'Conveyance Allowance', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(50, '6160', 'Arrear Salary', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(51, '6200', 'General & Administrative', 'Expense', 'Operating Expense', 43, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(52, '6390', 'Other Operating Expense', 'Expense', 'Operating Expense', 43, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(53, '6400', 'Other Operating Costs', 'Expense', 'Operating Expense', 43, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(54, '6410', 'Depreciation', 'Expense', 'Operating Expense', 53, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(55, '6420', 'Discount Allowed', 'Expense', 'Operating Expense', 53, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(56, '6430', 'Damaged Stock', 'Expense', 'Operating Expense', 53, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(57, '6440', 'Stock Short (adjustment)', 'Expense', 'Operating Expense', 53, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(58, '7000', 'NON-OPERATING', 'Expense', 'Non-operating Expense', NULL, 1, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(59, '7100', 'Interest Expense', 'Expense', 'Non-operating Expense', 58, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(60, '6210', 'Bank Charge', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(61, '6220', 'Breakfast', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(62, '6230', 'CNG & Fuel Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(63, '6240', 'Computer Accessories Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(64, '6250', 'Entertainment Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(65, '6260', 'Miscellaneous  Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(66, '6270', 'Overtime Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(67, '6280', 'Printing Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(68, '6290', 'Rent Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(69, '6300', 'Repair & Maintenance Exp. A/C - Car', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(70, '6310', 'Repair & Maintenance Exp. A/C - Parts , Plotter', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(71, '6320', 'Supplies Expense A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(72, '6330', 'Tour & Travels Exp. A/C', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(73, '6340', 'Transport Bill', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(74, '6350', 'Utility Bill', 'Expense', 'Operating Expense', 51, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(75, '1111', 'Cash in Hand', 'Asset', 'Current Asset', 3, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(76, '1112', 'DBBPLC', 'Asset', 'Current Asset', 3, 0, 0, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-11-29 14:33:53', '2026-11-29 14:33:53'),
(95, '1125', 'Service Bills Receivable', 'Asset', 'Current Asset', 2, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 16:23:53', '2026-11-29 16:23:53'),
(160, '4340', 'Gain on Asset Disposal', 'Income', 'Other Income', 36, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 18:44:19', '2026-11-29 18:44:19'),
(161, '6450', 'Loss on Asset Disposal', 'Expense', 'Operating Expense', 53, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-11-29 18:44:19', '2026-11-29 18:44:19'),
(488, '6135', 'Provident Fund Profit to Members', 'Expense', 'Operating Expense', 44, 0, 1, 0.00, '2026-01-01', NULL, 'Active', NULL, NULL, NULL, '2026-12-01 07:49:03', '2026-12-01 07:49:03'),
(855, '6460', 'Stock Valuation Variance', 'Expense', 'Operating Expense', 53, 0, 1, 0.00, NULL, NULL, 'Active', NULL, NULL, NULL, '2026-12-02 07:52:14', '2026-12-02 07:52:14');

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `interest` decimal(20,2) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `monthly_settlement` decimal(20,2) DEFAULT NULL,
  `start_month_id` int(11) DEFAULT NULL,
  `year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `note` longtext DEFAULT NULL,
  `attachment` varchar(100) DEFAULT NULL,
  `type` enum('Regular','Previous') NOT NULL DEFAULT 'Regular',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Deleted') NOT NULL DEFAULT 'Approved',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `admin_note` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loans`
--



-- --------------------------------------------------------

--
-- Table structure for table `loan_returns`
--

CREATE TABLE `loan_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(40) DEFAULT NULL,
  `loan_id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loan_returns`
--



-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `guard` varchar(20) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `username` varchar(120) DEFAULT NULL,
  `event` varchar(20) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_logs`
--



-- --------------------------------------------------------

--
-- Table structure for table `mail_boxes`
--

CREATE TABLE `mail_boxes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `domain` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `per_hour_limit` varchar(255) NOT NULL DEFAULT '40',
  `date` varchar(255) DEFAULT NULL,
  `time` varchar(255) DEFAULT NULL,
  `body` text NOT NULL,
  `template_code` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2019_12_14_000001_create_personal_access_tokens_table', 1),
(2, '2024_03_02_183016_create_employees_table', 1),
(3, '2024_03_03_031544_create_hotels_table', 1),
(7, '2024_03_03_032155_create_buyer_hotels_table', 2),
(8, '2024_03_03_032622_create_hotel_payment_histories_table', 2),
(9, '2024_03_03_033511_create_payment_methods_table', 3),
(10, '2024_03_03_033530_create_accounts_table', 3),
(14, '2024_03_03_033731_create_attendances_table', 4),
(15, '2024_03_03_034311_create_leave_types_table', 4),
(16, '2024_03_03_034413_create_attendance_applications_table', 4),
(17, '2024_03_03_035233_create_salary_types_table', 5),
(18, '2024_03_03_035245_create_salary_setups_table', 5),
(19, '2024_03_03_035256_create_salary_bonus_setups_table', 6),
(20, '2024_03_03_035312_create_loans_table', 6),
(21, '2024_03_03_035329_create_salary_advances_table', 6),
(22, '2024_03_03_035345_create_salary_generates_table', 6),
(23, '2024_03_03_035403_create_salary_payment_histories_table', 6),
(24, '2024_03_03_035430_create_expense_categories_table', 6),
(25, '2024_03_03_035450_create_expenses_table', 6),
(26, '2024_03_03_035456_create_expense_details_table', 6),
(27, '2024_03_03_035513_create_expense_payment_histories_table', 6),
(28, '2024_03_03_035544_create_module_types_table', 6),
(29, '2024_03_03_035558_create_transaction_histories_table', 6),
(30, '2024_03_03_035611_create_product_categories_table', 6),
(31, '2024_03_03_035616_create_products_table', 6),
(32, '2024_03_03_035625_create_product_images_table', 6),
(33, '2024_03_03_035739_create_transports_table', 6),
(34, '2024_03_03_035749_create_transport_payment_histories_table', 6),
(35, '2024_03_03_035924_create_orders_table', 6),
(36, '2024_03_03_035929_create_order_details_table', 6),
(37, '2024_03_03_035952_create_product_sizes_table', 6),
(38, '2024_03_03_040005_create_order_product_sizes_table', 6),
(39, '2024_03_03_040020_create_order_checking_types_table', 6),
(40, '2024_03_03_040032_create_order_checking_reports_table', 6),
(41, '2024_03_03_040052_create_warehouses_table', 6),
(42, '2024_03_03_040103_create_warehouse_orders_table', 6),
(43, '2024_03_03_040148_create_warehouse_order_packagings_table', 6),
(44, '2024_03_04_115312_create_product_labels_table', 7),
(45, '2024_03_04_115354_create_product_colors_table', 7),
(46, '2024_03_05_042510_create_user_infos_table', 8),
(47, '2024_03_26_151556_create_order_attributes_table', 9),
(48, '2024_03_27_042150_create_buyer_expense_categories_table', 10),
(49, '2024_03_27_043118_create_buyer_expense_transactions_table', 10),
(54, '2024_03_28_083451_create_order_payments_table', 11),
(55, '2024_03_28_083926_create_order_supplier_payments_table', 11),
(60, '2024_03_30_112259_create_quotations_table', 12),
(61, '2024_03_30_112305_create_quotation_details_table', 12),
(62, '2024_03_30_144233_create_buyer_accounts_table', 13),
(63, '2024_03_30_153142_create_deposits_table', 14),
(64, '2024_03_30_153247_create_withdrawals_table', 14),
(65, '2024_03_03_041052_create_sms_histories_table', 15),
(66, '2024_03_03_052816_create_sms_configs_table', 15),
(67, '2024_03_03_061244_create_domain_configs_table', 15),
(68, '2024_03_03_062905_create_mail_boxes_table', 15),
(69, '2024_03_03_091755_create_histories_table', 15),
(71, '2024_04_03_142943_create_buyer_invitations_table', 16),
(72, '2024_04_04_124954_create_quotation_attributes_table', 17),
(73, '2024_05_16_231317_create_account_transfers_table', 18),
(74, '2024_05_16_231331_create_buyer_account_transfers_table', 18),
(77, '2024_05_17_183300_create_office_commissions_table', 19),
(78, '2024_05_19_221015_create_product_categories_table', 20),
(79, '2024_05_19_221022_create_products_table', 20),
(80, '2024_05_19_223530_create_stocks_table', 20),
(81, '2024_05_19_223539_create_product_stocks_table', 20),
(82, '2024_05_23_145810_create_purchses_table', 21),
(83, '2024_05_23_145853_create_purchase_details_table', 21),
(84, '2024_05_28_082455_create_product_brands_table', 22),
(85, '2024_06_03_183527_create_product_damages_table', 23),
(86, '2024_07_27_010239_create_service_invoices_table', 24),
(87, '2024_07_27_010250_create_service_invoice_payments_table', 24),
(88, '2024_08_08_171035_create_purchase_returns_table', 25),
(89, '2024_08_08_171040_create_purchase_return_details_table', 25),
(90, '2024_08_08_171048_create_purchase_return_payments_table', 25),
(91, '2024_08_09_235947_create_order_returns_table', 26),
(92, '2024_08_09_235954_create_order_return_details_table', 26),
(93, '2024_08_09_235955_create_order_return_payments_table', 26),
(94, '2024_08_11_143921_create_customer_advances_table', 27),
(95, '2024_08_11_143930_create_supplier_advances_table', 27),
(98, '2024_08_12_143136_create_settlements_table', 28),
(99, '2024_08_16_222637_create_dinos_table', 29),
(100, '2024_08_16_223606_create_daily_reports_table', 29),
(101, '2024_10_23_111350_create_countries_table', 29),
(102, '2024_12_07_122734_create_conveyance_allowances_table', 30),
(103, '2024_12_07_122748_create_conveyance_allowance_payments_table', 30),
(105, '2024_12_07_122749_create_assets_table', 31),
(106, '2025_08_15_160951_create_cash_advances_table', 32),
(107, '2025_08_15_161354_create_deposit_cash_advances_table', 32),
(108, '2025_08_15_162222_create_return_cash_advances_table', 32),
(110, '2026_01_25_175215_create_support_attachments_table', 33),
(111, '2026_06_24_120000_seed_dynamic_website_content', 34),
(112, '2026_06_24_121000_expand_dynamic_website_labels', 35),
(113, '2026_06_24_122000_remove_hero_video_url', 36),
(116, '2026_09_06_120000_add_performance_indexes', 37),
(121, '2026_09_06_130000_add_missing_module_types', 38),
(122, '2026_09_06_140000_add_employee_submission_and_approval', 38),
(123, '2026_09_06_200000_add_theme_preferences', 39),
(124, '2026_09_07_100000_add_festival_bonus_and_provident_fund', 40),
(125, '2026_09_07_110000_add_bonus_and_pf_module_types', 41),
(126, '2026_09_07_120000_create_salary_increments_table', 42),
(127, '2026_09_17_120000_add_tax_deducted_at_source', 43),
(128, '2019_01_01_000001_create_admin_notifications_table', 44),
(129, '2019_01_01_000002_create_admin_password_resets_table', 44),
(130, '2019_01_01_000003_create_admins_table', 44),
(131, '2019_01_01_000004_create_customer_due_payments_table', 44),
(132, '2019_01_01_000005_create_customer_loan_payments_table', 44),
(133, '2019_01_01_000006_create_customer_loans_table', 44),
(134, '2019_01_01_000007_create_departments_table', 44),
(135, '2019_01_01_000008_create_extensions_table', 44),
(136, '2019_01_01_000009_create_failed_jobs_table', 44),
(137, '2019_01_01_000010_create_forms_table', 44),
(138, '2019_01_01_000011_create_frontends_table', 44),
(139, '2019_01_01_000012_create_general_settings_table', 44),
(140, '2019_01_01_000013_create_languages_table', 44),
(141, '2019_01_01_000014_create_months_table', 44),
(142, '2019_01_01_000015_create_notification_logs_table', 44),
(143, '2019_01_01_000016_create_notification_templates_table', 44),
(144, '2019_01_01_000017_create_official_loan_payments_table', 44),
(145, '2019_01_01_000018_create_official_loans_table', 44),
(146, '2019_01_01_000019_create_pages_table', 44),
(147, '2019_01_01_000020_create_password_reset_tokens_table', 44),
(148, '2019_01_01_000021_create_password_resets_table', 44),
(149, '2019_01_01_000022_create_permission_role_table', 44),
(150, '2019_01_01_000023_create_permissions_table', 44),
(151, '2019_01_01_000024_create_personal_access_tokens_table', 44),
(152, '2019_01_01_000025_create_requisition_details_table', 44),
(153, '2019_01_01_000026_create_requisitions_table', 44),
(154, '2019_01_01_000027_create_roles_table', 44),
(155, '2019_01_01_000028_create_salary_deductions_table', 44),
(156, '2019_01_01_000029_create_subscribers_table', 44),
(157, '2019_01_01_000030_create_supplier_due_payments_table', 44),
(158, '2019_01_01_000031_create_support_messages_table', 44),
(159, '2019_01_01_000032_create_support_tickets_table', 44),
(160, '2019_01_01_000033_create_user_logins_table', 44),
(161, '2019_01_01_000034_create_users_table', 44),
(162, '2019_01_01_000035_create_years_table', 44),
(163, '2026_09_05_000000_sync_columns_added_by_hand', 44),
(164, '2026_11_14_100000_seed_catalog_section', 45),
(165, '2026_11_14_110000_seed_menu_products_team', 46),
(166, '2026_11_14_120000_product_multi_categories', 47),
(167, '2026_11_14_130000_seed_partners_section', 48),
(168, '2026_11_29_100000_seed_mail_notification_templates', 49),
(169, '2026_11_29_120000_add_document_terms_and_notes', 50),
(170, '2026_11_29_130000_allow_decimal_return_quantity', 51),
(171, '2026_11_29_140000_add_due_adjusted_to_orders', 52),
(172, '2026_11_29_150000_add_settlement_screens', 53),
(173, '2026_11_29_160000_rework_purchase_module', 54),
(174, '2026_11_29_170000_link_orders_to_quotations', 55),
(175, '2026_11_29_180000_add_requisition_returns', 56),
(176, '2026_11_29_190000_record_customer_due_on_documents', 57),
(177, '2026_11_29_200000_permissions_for_sales_collection', 58),
(178, '2026_11_29_210000_recalculate_order_profit_without_tax', 59),
(179, '2026_11_29_220000_hr_payment_date_and_expense_pay_permission', 60),
(180, '2026_11_29_230000_fix_october_spelling', 61),
(181, '2026_11_29_240000_employee_requests', 62),
(182, '2026_11_29_250000_departments_and_employee_portal_access', 63),
(183, '2026_11_30_000000_create_ledger_accounts', 64),
(184, '2026_11_30_010000_create_financial_years', 65),
(186, '2026_11_30_020000_create_journal', 66),
(187, '2026_11_30_030000_trial_balance_permission', 67),
(188, '2026_11_30_040000_statement_permissions', 68),
(189, '2026_11_30_050000_fixed_assets_and_depreciation', 69),
(190, '2026_11_30_060000_ratios_permission', 70),
(191, '2026_11_30_070000_provident_fund_shares', 71),
(192, '2026_11_30_080000_operating_cost_permission', 72),
(193, '2026_11_30_090000_year_end_permissions', 73),
(194, '2026_11_30_100000_audit_fixes_permissions', 74),
(195, '2026_11_30_110000_permission_screen_permissions', 75),
(196, '2026_12_01_000000_service_bill_tax_columns', 76),
(197, '2026_12_01_010000_service_tax_direction', 77),
(198, '2026_12_01_020000_customer_service_tax_rates', 78),
(199, '2026_12_01_030000_service_review_permission', 79),
(200, '2026_12_02_000000_create_cheques_table', 80),
(201, '2026_12_02_010000_cheque_permissions', 80),
(202, '2026_12_03_000000_create_bank_reconciliations_table', 81),
(203, '2026_12_03_010000_reconciliation_permissions', 81),
(204, '2026_12_04_000000_restrict_privileged_permissions', 82),
(205, '2026_12_05_000000_create_audit_tables', 83),
(206, '2026_12_05_010000_ageing_report_permissions', 84),
(207, '2026_12_05_020000_cashflow_ledger_permissions', 85),
(208, '2026_12_05_030000_party_ledger_permissions', 86),
(209, '2026_12_05_040000_ledger_email_permission', 87),
(210, '2026_12_05_050000_ledger_bulk_email_permissions', 88),
(211, '2026_12_06_010000_provident_fund_reports', 89),
(212, '2026_12_07_000000_create_website_lead_tables', 90),
(213, '2026_12_07_010000_website_lead_permissions', 90),
(214, '2026_12_08_000000_website_seo', 91),
(215, '2026_12_09_000000_website_faq', 92),
(216, '2026_12_10_000000_website_analytics', 93),
(217, '2026_12_02_110000_post_fixed_assets_to_the_books', 94),
(218, '2026_12_02_130000_mark_equipment_account_as_system', 95),
(219, '2026_12_02_150000_unique_salary_generates', 96),
(220, '2026_12_02_160000_add_hot_path_indexes', 97),
(221, '2026_12_02_180000_unique_business_keys', 98),
(222, '2026_12_02_170000_stock_valuation_option', 99),
(223, '2026_12_02_190001_db02_stage1_cash_book', 100),
(224, '2026_12_02_190002_db02_stage2_sales', 101),
(225, '2026_12_02_190003_db02_stage3_purchases', 102),
(226, '2026_12_02_190004_db02_stage4_hr_payroll', 103),
(227, '2026_12_02_190005_db02_stage5_expense_service_assets', 104),
(228, '2026_12_02_190006_db02_stage6_verify', 105),
(229, '2026_12_02_200001_db01_core_foreign_keys', 106),
(230, '2026_12_02_210000_fun01_mail_history_and_sec_permissions', 107);

-- --------------------------------------------------------

--
-- Table structure for table `module_types`
--

CREATE TABLE `module_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `short_code` varchar(10) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `module_types`
--

INSERT INTO `module_types` (`id`, `name`, `short_code`, `entry_id`, `edit_id`, `edit_at`, `deleted_id`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Opening Balance', 'OB', 1, NULL, NULL, NULL, 'Active', NULL, '2024-04-01 03:59:20', '2024-04-01 03:59:20'),
(2, 'Sales Order Payment', 'SOP', 1, 1, '2025-08-15 18:48:32', NULL, 'Active', NULL, '2024-04-01 03:59:41', '2025-08-15 18:48:32'),
(3, 'Purchase Supplier Payment', 'PSP', 1, 1, '2025-08-15 18:48:44', NULL, 'Active', NULL, '2024-04-01 03:59:51', '2025-08-15 18:48:44'),
(4, 'Purchase Return Payment', 'PRP', 1, 1, '2024-08-08 18:39:53', NULL, 'Active', NULL, '2024-04-01 04:00:28', '2024-08-08 18:39:53'),
(5, 'Expense', 'OE', 1, NULL, NULL, NULL, 'Active', NULL, '2024-04-01 04:00:46', '2024-04-01 04:00:46'),
(6, 'Salary Expense', 'SE', 1, NULL, NULL, NULL, 'Active', NULL, '2024-04-01 04:01:29', '2024-04-01 04:01:29'),
(7, 'Amount Deposit', 'AD', 1, 1, '2025-08-15 17:29:49', NULL, 'Active', NULL, '2024-04-01 04:01:41', '2025-08-15 17:29:49'),
(8, 'Amount Withdrawal', 'AW', 1, 1, '2025-08-15 17:41:30', NULL, 'Active', NULL, '2024-04-01 04:01:54', '2025-08-15 17:41:30'),
(9, 'Account Balance Transfer', 'ABT', 1, 1, '2025-08-15 17:17:16', NULL, 'Active', NULL, '2024-05-16 17:47:59', '2025-08-15 17:17:16'),
(10, 'Sales Return Payment', 'SRP', 1, 1, '2025-08-15 18:48:59', NULL, 'Active', NULL, '2024-08-10 05:16:41', '2025-08-15 18:48:59'),
(11, 'Service Payment', 'SP', 1, NULL, NULL, NULL, 'Active', NULL, '2024-08-10 06:02:49', '2024-08-10 06:02:49'),
(12, 'Salary Advance', 'SA', 1, NULL, NULL, NULL, 'Active', NULL, '2024-08-10 07:39:10', '2024-08-10 07:39:10'),
(13, 'Loan Payment', 'LNP', 1, 1, '2024-08-10 08:07:18', NULL, 'Active', NULL, '2024-08-10 08:06:53', '2024-08-10 08:07:18'),
(14, 'Salary', 'SY', 1, NULL, NULL, NULL, 'Active', NULL, '2024-08-10 08:07:07', '2024-08-10 08:07:07'),
(15, 'Customer Advance Amount', 'CAA', 1, 1, '2025-08-15 17:54:14', NULL, 'Active', NULL, '2024-08-12 06:46:13', '2025-08-15 17:54:14'),
(16, 'Supplier Advance Amount', 'SAA', 1, 1, '2025-08-15 17:54:35', NULL, 'Active', NULL, '2024-08-12 06:56:28', '2025-08-15 17:54:35'),
(17, 'Customer Due Amount Receive', 'CDAR', 1, 1, '2025-08-15 18:59:15', NULL, 'Active', NULL, '2024-12-21 17:30:47', '2025-08-15 18:59:15'),
(18, 'Supplier Due Payment', 'SDP', 1, NULL, NULL, NULL, 'Active', NULL, '2024-12-21 18:35:49', '2024-12-21 18:35:49'),
(19, 'Conveyance Allowance Payment', 'CAP', 1, 1, '2025-08-15 19:52:06', NULL, 'Active', NULL, '2025-08-15 19:47:46', '2025-08-15 19:52:06'),
(20, 'Cash Advance Deposit', 'CAD', 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-06 13:11:31', '2026-09-06 13:11:31'),
(21, 'Cash Advance Return', 'CAR', 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-06 13:11:31', '2026-09-06 13:11:31'),
(22, 'Official Loan', 'OFL', 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-06 13:11:31', '2026-09-06 13:11:31'),
(23, 'Customer Loan', 'CSL', 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-06 13:11:31', '2026-09-06 13:11:31'),
(24, 'Customer Loan Payment', 'CLP', 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-06 13:11:31', '2026-09-06 13:11:31'),
(25, 'Official Loan Payment', 'OLP', 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-06 13:11:31', '2026-09-06 13:11:31'),
(26, 'Festival Bonus Payment', 'FBP', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-07 06:12:41', '2026-09-07 06:12:41'),
(27, 'Provident Fund', 'PF', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-07 06:12:41', '2026-09-07 06:12:41'),
(28, 'Over Time Allowance', 'OTA', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-07 06:40:46', '2026-09-07 06:40:46'),
(29, 'Employee Loan Return', 'ELR', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-07 06:40:46', '2026-09-07 06:40:46'),
(30, 'VAT Deducted at Source (Receivable)', 'VDSR', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-17 12:30:33', '2026-09-17 12:30:33'),
(31, 'AIT Deducted at Source (Receivable)', 'AITR', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-17 12:30:33', '2026-09-17 12:30:33'),
(32, 'VAT Withheld from Supplier (Payable)', 'VDSP', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-17 12:30:33', '2026-09-17 12:30:33'),
(33, 'AIT Withheld from Supplier (Payable)', 'AITP', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-09-17 12:30:33', '2026-09-17 12:30:33'),
(34, 'Customer Settlement', 'CSTM', 1, NULL, NULL, NULL, 'Active', NULL, '2026-11-29 10:21:04', '2026-11-29 10:21:04'),
(35, 'Supplier Settlement', 'SSTM', 1, NULL, NULL, NULL, 'Active', NULL, '2026-11-29 10:21:04', '2026-11-29 10:21:04'),
(36, 'VAT Deducted at Source (Service)', NULL, NULL, NULL, NULL, NULL, 'Active', NULL, NULL, NULL),
(37, 'AIT Deducted at Source (Service)', NULL, NULL, NULL, NULL, NULL, 'Active', NULL, NULL, NULL),
(38, 'Fixed Asset Purchase', 'FAP', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-12-02 05:14:17', '2026-12-02 05:14:17'),
(39, 'Fixed Asset Sale', 'FAS', NULL, NULL, NULL, NULL, 'Active', NULL, '2026-12-02 05:14:17', '2026-12-02 05:14:17');

-- --------------------------------------------------------

--
-- Table structure for table `months`
--

CREATE TABLE `months` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `name_ban` varchar(255) DEFAULT NULL,
  `number` int(11) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `months`
--

INSERT INTO `months` (`id`, `name`, `name_ban`, `number`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'January', 'জানুয়ারি', 1, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(2, 'February', 'ফেব্রুয়ারি', 2, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(3, 'March', 'মার্চ', 3, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(4, 'April', 'এপ্রিল', 4, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(5, 'May', 'মে', 5, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(6, 'June', 'জুন', 6, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(7, 'July', 'জুলাই', 7, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(8, 'August', 'আগস্ট', 8, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(9, 'September', 'সেপ্টেম্বর', 9, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(10, 'October', 'অক্টোবর', 10, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(11, 'November', 'নভেম্বর', 11, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35'),
(12, 'December', 'ডিসেম্বর', 12, 'Active', '2023-09-12 04:11:35', '2023-09-12 04:11:35', '2023-09-12 04:11:35');

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `sender` varchar(40) DEFAULT NULL,
  `sent_from` varchar(40) DEFAULT NULL,
  `sent_to` varchar(40) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `notification_type` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_logs`
--



-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

CREATE TABLE `notification_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `act` varchar(40) DEFAULT NULL,
  `name` varchar(40) DEFAULT NULL,
  `subj` varchar(255) DEFAULT NULL,
  `email_body` text DEFAULT NULL,
  `sms_body` text DEFAULT NULL,
  `shortcodes` text DEFAULT NULL,
  `email_status` tinyint(1) NOT NULL DEFAULT 1,
  `sms_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `act`, `name`, `subj`, `email_body`, `sms_body`, `shortcodes`, `email_status`, `sms_status`, `created_at`, `updated_at`) VALUES
(1, 'DEFAULT', 'Default', '{{subject}}', '{{message}}', '{{message}}', '{\"subject\":\"Subject\",\"message\":\"Message\"}', 1, 0, '2026-11-29 09:02:09', '2026-11-29 09:02:09'),
(2, 'PASS_RESET_CODE', 'Password Reset Code', 'Your password reset code', '<p>Use this code to reset your password:</p><p style=\"font-size:32px;font-weight:700;letter-spacing:8px;text-align:center;background:#f6f7fb;border-radius:10px;padding:16px;color:#1e2a78;\">{{code}}</p><p>The code works for {{minutes}} minutes.</p><p style=\"color:#626a8a;font-size:13px;\">Requested on {{time}} from {{browser}} on {{operating_system}} (IP {{ip}}). If this was not you, ignore this email; your password has not changed.</p>', 'Your password reset code is {{code}}', '{\"code\":\"Reset code\",\"minutes\":\"Minutes the code stays valid\",\"time\":\"Time of the request\",\"ip\":\"IP address\",\"browser\":\"Browser\",\"operating_system\":\"Operating system\"}', 1, 0, '2026-11-29 09:02:09', '2026-11-29 09:02:09'),
(3, 'PASS_RESET_DONE', 'Password Reset Confirmation', 'Your password has been changed', '<p>Your password was changed on {{time}} from {{browser}} on {{operating_system}} (IP {{ip}}).</p><p>If you did not do this, contact your administrator right away.</p>', 'Your password has been changed', '{\"time\":\"Time of the request\",\"ip\":\"IP address\",\"browser\":\"Browser\",\"operating_system\":\"Operating system\"}', 1, 0, '2026-11-29 09:02:09', '2026-11-29 09:02:09');

-- --------------------------------------------------------

--
-- Table structure for table `office_commissions`
--

CREATE TABLE `office_commissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `from_account_id` int(10) UNSIGNED NOT NULL,
  `buyer_id` int(10) UNSIGNED NOT NULL,
  `buyer_account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Settled','Inactive','Deleted') NOT NULL DEFAULT 'Settled',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `official_loans`
--

CREATE TABLE `official_loans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `interest` decimal(20,2) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `monthly_settlement` decimal(20,2) DEFAULT NULL,
  `start_month_id` int(10) UNSIGNED DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` int(10) UNSIGNED DEFAULT NULL,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `official_loan_payments`
--

CREATE TABLE `official_loan_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `official_loan_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `oid` varchar(255) DEFAULT NULL,
  `invoice_no` varchar(100) DEFAULT NULL,
  `po_number` varchar(100) DEFAULT NULL,
  `po_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `media` text DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `commission` decimal(20,2) DEFAULT NULL,
  `commission_amount` decimal(20,2) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `purchase_amount` decimal(20,2) DEFAULT NULL,
  `sub_total` decimal(20,2) DEFAULT NULL,
  `discount_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `discount` decimal(20,2) DEFAULT NULL,
  `discount_amount` decimal(20,2) DEFAULT NULL,
  `vat_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `vat` decimal(20,2) DEFAULT NULL,
  `vat_amount` decimal(20,2) DEFAULT NULL,
  `ait_type` enum('Fixed','Percentage') DEFAULT 'Fixed',
  `ait` decimal(20,2) DEFAULT NULL,
  `ait_amount` decimal(20,2) DEFAULT NULL,
  `totalamount` decimal(20,2) DEFAULT NULL,
  `return_purchase_amount` decimal(20,2) DEFAULT NULL,
  `return_amount` decimal(20,2) DEFAULT NULL,
  `net_amount` decimal(20,2) DEFAULT NULL,
  `profit` decimal(20,2) DEFAULT NULL,
  `advance_paid_amount` decimal(20,2) DEFAULT NULL,
  `paid_amount` decimal(20,2) DEFAULT NULL,
  `order_due` decimal(20,2) DEFAULT NULL,
  `due_adjusted` decimal(20,2) NOT NULL DEFAULT 0.00,
  `previous_due` decimal(20,2) DEFAULT NULL,
  `customer_due` decimal(20,2) DEFAULT NULL,
  `payment_status` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `terms` text DEFAULT NULL,
  `challan_terms` text DEFAULT NULL,
  `quotation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total_due` decimal(20,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--



-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_price` decimal(20,2) DEFAULT NULL,
  `purchase_total` decimal(20,2) DEFAULT NULL,
  `price` decimal(20,4) DEFAULT NULL,
  `qty` double DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `paymentstatus` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `delivery_qty` bigint(20) DEFAULT NULL,
  `pending_qty` bigint(20) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `order_payments`
--

CREATE TABLE `order_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `payment_type` varchar(50) DEFAULT NULL,
  `less_amount` decimal(20,2) DEFAULT NULL,
  `vat_deducted_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ait_deducted_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `other_less_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_challan_no` varchar(100) DEFAULT NULL,
  `ait_challan_no` varchar(100) DEFAULT NULL,
  `advance_amount` decimal(20,2) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Unpaid','Paid','Inactive','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_payments`
--



-- --------------------------------------------------------

--
-- Table structure for table `order_returns`
--

CREATE TABLE `order_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `purchase_total` decimal(20,2) DEFAULT NULL,
  `discount_amount` decimal(20,2) DEFAULT NULL,
  `vat_amount` decimal(20,2) DEFAULT NULL,
  `ait_amount` decimal(20,2) DEFAULT NULL,
  `totalamount` decimal(20,2) DEFAULT NULL,
  `payment_status` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_returns`
--



-- --------------------------------------------------------

--
-- Table structure for table `order_return_details`
--

CREATE TABLE `order_return_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_return_id` bigint(20) UNSIGNED NOT NULL,
  `order_detail_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_price` decimal(20,2) DEFAULT NULL,
  `purchase_total` decimal(20,2) DEFAULT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `price` decimal(20,4) DEFAULT NULL,
  `qty` double DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_return_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `order_return_payments`
--

CREATE TABLE `order_return_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(50) DEFAULT NULL,
  `order_return_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_supplier_payments`
--

CREATE TABLE `order_supplier_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `purchase_id` bigint(20) UNSIGNED DEFAULT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `payment_type` varchar(20) DEFAULT NULL,
  `advance_amount` decimal(20,2) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `less_amount` decimal(20,2) DEFAULT NULL,
  `vat_deducted_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ait_deducted_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `other_less_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_challan_no` varchar(100) DEFAULT NULL,
  `ait_challan_no` varchar(100) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Unpaid','Partial','Paid','Inactive','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_supplier_payments`
--



-- --------------------------------------------------------

--
-- Table structure for table `over_time_allowances`
--

CREATE TABLE `over_time_allowances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(40) DEFAULT NULL,
  `date` date NOT NULL,
  `year` varchar(8) DEFAULT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `over_time_allowances`
--



-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(40) DEFAULT NULL,
  `slug` varchar(40) DEFAULT NULL,
  `secs` text DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `name`, `slug`, `secs`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 'HOME', '/', NULL, 1, '2020-07-11 06:23:58', '2026-01-25 06:29:35'),
(5, 'Contact', 'contact', NULL, 1, '2020-10-22 01:14:53', '2024-02-24 20:00:50'),
(29, 'About', 'about', '[\"about_section\"]', 0, '2024-02-04 05:00:47', '2024-02-24 20:01:01');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `email` varchar(40) DEFAULT NULL,
  `token` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `accepts_cheque` tinyint(1) NOT NULL DEFAULT 0,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `name`, `accepts_cheque`, `entry_id`, `edit_id`, `edit_at`, `deleted_id`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Bank', 1, 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-25 21:23:04', '2024-03-25 21:23:04'),
(2, 'Mobile Banking', 0, 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-25 21:23:28', '2024-03-25 21:23:28'),
(3, 'Cash', 0, 1, NULL, NULL, NULL, 'Active', NULL, '2024-03-25 21:23:43', '2024-03-25 21:23:43'),
(4, 'Tax at Source', 0, 1, NULL, NULL, NULL, 'Active', NULL, '2026-09-17 12:30:33', '2026-09-17 12:30:33');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(40) DEFAULT NULL,
  `group` varchar(40) DEFAULT NULL,
  `code` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `group`, `code`) VALUES
(1, 'Quotation Index', 'Quotation', 'admin.quotation.index'),
(2, 'Quotation Create', 'Quotation', 'admin.quotation.create'),
(3, 'Quotation Store', 'Quotation', 'admin.quotation.store'),
(4, 'Quotation Show', 'Quotation', 'admin.quotation.show'),
(5, 'Quotation Edit', 'Quotation', 'admin.quotation.edit'),
(6, 'Quotation Update', 'Quotation', 'admin.quotation.update'),
(7, 'Quotation Destroy', 'Quotation', 'admin.quotation.destroy'),
(8, 'Quotations Searchproduct', 'Quotations', 'admin.quotations.searchProduct'),
(9, 'Quotations Searchcustomer', 'Quotations', 'admin.quotations.searchCustomer'),
(10, 'Quotations Getproducts', 'Quotations', 'admin.quotations.getProducts'),
(11, 'Quotations Addproduct', 'Quotations', 'admin.quotations.addProduct'),
(12, 'Quotations Updateproduct', 'Quotations', 'admin.quotations.updateProduct'),
(13, 'Quotations Deleteproduct', 'Quotations', 'admin.quotations.deleteProduct'),
(14, 'Quotation Invoice Print', 'Quotation', 'admin.quotation.invoice.print'),
(15, 'Quotation Challan Print', 'Quotation', 'admin.quotation.challan.print'),
(22, 'Quotationdetail Destroy', 'Quotationdetail', 'admin.quotationdetail.destroy'),
(23, 'Requisition Index', 'Requisition', 'admin.requisition.index'),
(24, 'Requisition Create', 'Requisition', 'admin.requisition.create'),
(25, 'Requisition Store', 'Requisition', 'admin.requisition.store'),
(26, 'Requisition Show', 'Requisition', 'admin.requisition.show'),
(27, 'Requisition Edit', 'Requisition', 'admin.requisition.edit'),
(28, 'Requisition Update', 'Requisition', 'admin.requisition.update'),
(29, 'Requisition Destroy', 'Requisition', 'admin.requisition.destroy'),
(30, 'Requisitions Searchproduct', 'Requisitions', 'admin.requisitions.searchProduct'),
(31, 'Requisitions Searchemployee', 'Requisitions', 'admin.requisitions.searchEmployee'),
(32, 'Requisitions Getproducts', 'Requisitions', 'admin.requisitions.getProducts'),
(33, 'Requisitions Addproduct', 'Requisitions', 'admin.requisitions.addProduct'),
(34, 'Requisitions Updateproduct', 'Requisitions', 'admin.requisitions.updateProduct'),
(35, 'Requisitions Deleteproduct', 'Requisitions', 'admin.requisitions.deleteProduct'),
(36, 'Requisition Invoice Print', 'Requisition', 'admin.requisition.invoice.print'),
(37, 'Requisition Challan Print', 'Requisition', 'admin.requisition.challan.print'),
(44, 'Requisitiondetail Destroy', 'Requisitiondetail', 'admin.requisitiondetail.destroy'),
(45, 'Order Index', 'Order', 'admin.order.index'),
(46, 'Order Create', 'Order', 'admin.order.create'),
(47, 'Order Store', 'Order', 'admin.order.store'),
(48, 'Order Show', 'Order', 'admin.order.show'),
(49, 'Order Edit', 'Order', 'admin.order.edit'),
(50, 'Order Update', 'Order', 'admin.order.update'),
(51, 'Order Destroy', 'Order', 'admin.order.destroy'),
(52, 'Order Searchproduct', 'Order', 'admin.order.searchProduct'),
(53, 'Order Searchcustomer', 'Order', 'admin.order.searchCustomer'),
(54, 'Order Searchreferance', 'Order', 'admin.order.searchReferance'),
(55, 'Order Getproducts', 'Order', 'admin.order.getProducts'),
(56, 'Order Addproduct', 'Order', 'admin.order.addProduct'),
(57, 'Order Updateproduct', 'Order', 'admin.order.updateProduct'),
(58, 'Order Deleteproduct', 'Order', 'admin.order.deleteProduct'),
(59, 'Order Product Delivery', 'Order', 'admin.order.product.delivery'),
(60, 'Order Invoice Print', 'Order', 'admin.order.invoice.print'),
(61, 'Order Challan Print', 'Order', 'admin.order.challan.print'),
(68, 'Orderdetail Destroy', 'Orderdetail', 'admin.orderdetail.destroy'),
(69, 'Orderpayment Index', 'Orderpayment', 'admin.orderpayment.index'),
(70, 'Orderpayment Create', 'Orderpayment', 'admin.orderpayment.create'),
(71, 'Orderpayment Store', 'Orderpayment', 'admin.orderpayment.store'),
(72, 'Orderpayment Show', 'Orderpayment', 'admin.orderpayment.show'),
(73, 'Orderpayment Edit', 'Orderpayment', 'admin.orderpayment.edit'),
(74, 'Orderpayment Update', 'Orderpayment', 'admin.orderpayment.update'),
(75, 'Orderpayment Destroy', 'Orderpayment', 'admin.orderpayment.destroy'),
(76, 'Orderreturn Index', 'Orderreturn', 'admin.orderreturn.index'),
(77, 'Orderreturn Create', 'Orderreturn', 'admin.orderreturn.create'),
(78, 'Orderreturn Store', 'Orderreturn', 'admin.orderreturn.store'),
(79, 'Orderreturn Show', 'Orderreturn', 'admin.orderreturn.show'),
(80, 'Orderreturn Edit', 'Orderreturn', 'admin.orderreturn.edit'),
(81, 'Orderreturn Update', 'Orderreturn', 'admin.orderreturn.update'),
(82, 'Orderreturn Destroy', 'Orderreturn', 'admin.orderreturn.destroy'),
(83, 'Orderreturnpayment Index', 'Orderreturnpayment', 'admin.orderreturnpayment.index'),
(84, 'Orderreturnpayment Create', 'Orderreturnpayment', 'admin.orderreturnpayment.create'),
(85, 'Orderreturnpayment Store', 'Orderreturnpayment', 'admin.orderreturnpayment.store'),
(86, 'Orderreturnpayment Show', 'Orderreturnpayment', 'admin.orderreturnpayment.show'),
(87, 'Orderreturnpayment Edit', 'Orderreturnpayment', 'admin.orderreturnpayment.edit'),
(88, 'Orderreturnpayment Update', 'Orderreturnpayment', 'admin.orderreturnpayment.update'),
(89, 'Orderreturnpayment Destroy', 'Orderreturnpayment', 'admin.orderreturnpayment.destroy'),
(90, 'Purchase Index', 'Purchase', 'admin.purchase.index'),
(91, 'Purchase Create', 'Purchase', 'admin.purchase.create'),
(92, 'Purchase Store', 'Purchase', 'admin.purchase.store'),
(93, 'Purchase Show', 'Purchase', 'admin.purchase.show'),
(94, 'Purchase Edit', 'Purchase', 'admin.purchase.edit'),
(95, 'Purchase Update', 'Purchase', 'admin.purchase.update'),
(96, 'Purchase Destroy', 'Purchase', 'admin.purchase.destroy'),
(97, 'Purchase Product Delivery', 'Purchase', 'admin.purchase.product.delivery'),
(98, 'Purchase Invoice Print', 'Purchase', 'admin.purchase.invoice.print'),
(99, 'Purchase Searchproduct', 'Purchase', 'admin.purchase.searchProduct'),
(100, 'Purchase Searchsupplier', 'Purchase', 'admin.purchase.searchSupplier'),
(101, 'Purchase Getproducts', 'Purchase', 'admin.purchase.getProducts'),
(102, 'Purchase Addproduct', 'Purchase', 'admin.purchase.addProduct'),
(103, 'Purchase Updateproduct', 'Purchase', 'admin.purchase.updateProduct'),
(104, 'Purchase Deleteproduct', 'Purchase', 'admin.purchase.deleteProduct'),
(105, 'Ordersupplierpayment Index', 'Ordersupplierpayment', 'admin.ordersupplierpayment.index'),
(106, 'Ordersupplierpayment Create', 'Ordersupplierpayment', 'admin.ordersupplierpayment.create'),
(107, 'Ordersupplierpayment Store', 'Ordersupplierpayment', 'admin.ordersupplierpayment.store'),
(108, 'Ordersupplierpayment Show', 'Ordersupplierpayment', 'admin.ordersupplierpayment.show'),
(109, 'Ordersupplierpayment Edit', 'Ordersupplierpayment', 'admin.ordersupplierpayment.edit'),
(110, 'Ordersupplierpayment Update', 'Ordersupplierpayment', 'admin.ordersupplierpayment.update'),
(111, 'Ordersupplierpayment Destroy', 'Ordersupplierpayment', 'admin.ordersupplierpayment.destroy'),
(112, 'Purchasereturn Index', 'Purchasereturn', 'admin.purchasereturn.index'),
(113, 'Purchasereturn Create', 'Purchasereturn', 'admin.purchasereturn.create'),
(114, 'Purchasereturn Store', 'Purchasereturn', 'admin.purchasereturn.store'),
(115, 'Purchasereturn Show', 'Purchasereturn', 'admin.purchasereturn.show'),
(116, 'Purchasereturn Edit', 'Purchasereturn', 'admin.purchasereturn.edit'),
(117, 'Purchasereturn Update', 'Purchasereturn', 'admin.purchasereturn.update'),
(118, 'Purchasereturn Destroy', 'Purchasereturn', 'admin.purchasereturn.destroy'),
(126, 'Purchasereturnpayment Index', 'Purchasereturnpayment', 'admin.purchasereturnpayment.index'),
(127, 'Purchasereturnpayment Create', 'Purchasereturnpayment', 'admin.purchasereturnpayment.create'),
(128, 'Purchasereturnpayment Store', 'Purchasereturnpayment', 'admin.purchasereturnpayment.store'),
(129, 'Purchasereturnpayment Show', 'Purchasereturnpayment', 'admin.purchasereturnpayment.show'),
(130, 'Purchasereturnpayment Edit', 'Purchasereturnpayment', 'admin.purchasereturnpayment.edit'),
(131, 'Purchasereturnpayment Update', 'Purchasereturnpayment', 'admin.purchasereturnpayment.update'),
(132, 'Purchasereturnpayment Destroy', 'Purchasereturnpayment', 'admin.purchasereturnpayment.destroy'),
(133, 'Employee Index', 'Employee', 'admin.employee.index'),
(134, 'Employee Create', 'Employee', 'admin.employee.create'),
(135, 'Employee Store', 'Employee', 'admin.employee.store'),
(136, 'Employee Show', 'Employee', 'admin.employee.show'),
(137, 'Employee Edit', 'Employee', 'admin.employee.edit'),
(138, 'Employee Update', 'Employee', 'admin.employee.update'),
(139, 'Employee Destroy', 'Employee', 'admin.employee.destroy'),
(140, 'Salarytype Index', 'Salarytype', 'admin.salarytype.index'),
(141, 'Salarytype Create', 'Salarytype', 'admin.salarytype.create'),
(142, 'Salarytype Store', 'Salarytype', 'admin.salarytype.store'),
(143, 'Salarytype Show', 'Salarytype', 'admin.salarytype.show'),
(144, 'Salarytype Edit', 'Salarytype', 'admin.salarytype.edit'),
(145, 'Salarytype Update', 'Salarytype', 'admin.salarytype.update'),
(146, 'Salarytype Destroy', 'Salarytype', 'admin.salarytype.destroy'),
(147, 'Salaryadvance Index', 'Salaryadvance', 'admin.salaryadvance.index'),
(148, 'Salaryadvance Create', 'Salaryadvance', 'admin.salaryadvance.create'),
(149, 'Salaryadvance Store', 'Salaryadvance', 'admin.salaryadvance.store'),
(150, 'Salaryadvance Show', 'Salaryadvance', 'admin.salaryadvance.show'),
(151, 'Salaryadvance Edit', 'Salaryadvance', 'admin.salaryadvance.edit'),
(152, 'Salaryadvance Update', 'Salaryadvance', 'admin.salaryadvance.update'),
(153, 'Salaryadvance Destroy', 'Salaryadvance', 'admin.salaryadvance.destroy'),
(154, 'Salarybonussetup Index', 'Salarybonussetup', 'admin.salarybonussetup.index'),
(155, 'Salarybonussetup Create', 'Salarybonussetup', 'admin.salarybonussetup.create'),
(156, 'Salarybonussetup Store', 'Salarybonussetup', 'admin.salarybonussetup.store'),
(157, 'Salarybonussetup Show', 'Salarybonussetup', 'admin.salarybonussetup.show'),
(158, 'Salarybonussetup Edit', 'Salarybonussetup', 'admin.salarybonussetup.edit'),
(159, 'Salarybonussetup Update', 'Salarybonussetup', 'admin.salarybonussetup.update'),
(160, 'Salarybonussetup Destroy', 'Salarybonussetup', 'admin.salarybonussetup.destroy'),
(161, 'Loan Index', 'Loan', 'admin.loan.index'),
(162, 'Loan Create', 'Loan', 'admin.loan.create'),
(163, 'Loan Store', 'Loan', 'admin.loan.store'),
(164, 'Loan Show', 'Loan', 'admin.loan.show'),
(165, 'Loan Edit', 'Loan', 'admin.loan.edit'),
(166, 'Loan Update', 'Loan', 'admin.loan.update'),
(167, 'Loan Destroy', 'Loan', 'admin.loan.destroy'),
(168, 'Salarydeduction Index', 'Salarydeduction', 'admin.salarydeduction.index'),
(169, 'Salarydeduction Create', 'Salarydeduction', 'admin.salarydeduction.create'),
(170, 'Salarydeduction Store', 'Salarydeduction', 'admin.salarydeduction.store'),
(171, 'Salarydeduction Show', 'Salarydeduction', 'admin.salarydeduction.show'),
(172, 'Salarydeduction Edit', 'Salarydeduction', 'admin.salarydeduction.edit'),
(173, 'Salarydeduction Update', 'Salarydeduction', 'admin.salarydeduction.update'),
(174, 'Salarydeduction Destroy', 'Salarydeduction', 'admin.salarydeduction.destroy'),
(177, 'Salarysetup Store', 'Salarysetup', 'admin.salarysetup.store'),
(182, 'Salarygenerate Index', 'Salarygenerate', 'admin.salarygenerate.index'),
(183, 'Salarygenerate Create', 'Salarygenerate', 'admin.salarygenerate.create'),
(184, 'Salarygenerate Store', 'Salarygenerate', 'admin.salarygenerate.store'),
(185, 'Salarygenerate Show', 'Salarygenerate', 'admin.salarygenerate.show'),
(186, 'Salarygenerate Edit', 'Salarygenerate', 'admin.salarygenerate.edit'),
(187, 'Salarygenerate Update', 'Salarygenerate', 'admin.salarygenerate.update'),
(188, 'Salarygenerate Destroy', 'Salarygenerate', 'admin.salarygenerate.destroy'),
(189, 'Salarypaymenthistory Index', 'Salarypaymenthistory', 'admin.salarypaymenthistory.index'),
(190, 'Salarypaymenthistory Create', 'Salarypaymenthistory', 'admin.salarypaymenthistory.create'),
(191, 'Salarypaymenthistory Store', 'Salarypaymenthistory', 'admin.salarypaymenthistory.store'),
(192, 'Salarypaymenthistory Show', 'Salarypaymenthistory', 'admin.salarypaymenthistory.show'),
(193, 'Salarypaymenthistory Edit', 'Salarypaymenthistory', 'admin.salarypaymenthistory.edit'),
(194, 'Salarypaymenthistory Update', 'Salarypaymenthistory', 'admin.salarypaymenthistory.update'),
(195, 'Salarypaymenthistory Destroy', 'Salarypaymenthistory', 'admin.salarypaymenthistory.destroy'),
(196, 'Conveyanceallowance Index', 'Conveyanceallowance', 'admin.conveyanceallowance.index'),
(197, 'Conveyanceallowance Create', 'Conveyanceallowance', 'admin.conveyanceallowance.create'),
(198, 'Conveyanceallowance Store', 'Conveyanceallowance', 'admin.conveyanceallowance.store'),
(199, 'Conveyanceallowance Show', 'Conveyanceallowance', 'admin.conveyanceallowance.show'),
(200, 'Conveyanceallowance Edit', 'Conveyanceallowance', 'admin.conveyanceallowance.edit'),
(201, 'Conveyanceallowance Update', 'Conveyanceallowance', 'admin.conveyanceallowance.update'),
(202, 'Conveyanceallowance Destroy', 'Conveyanceallowance', 'admin.conveyanceallowance.destroy'),
(203, 'Conveyanceallowancepayment Index', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.index'),
(204, 'Conveyanceallowancepayment Create', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.create'),
(205, 'Conveyanceallowancepayment Store', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.store'),
(206, 'Conveyanceallowancepayment Show', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.show'),
(207, 'Conveyanceallowancepayment Edit', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.edit'),
(208, 'Conveyanceallowancepayment Update', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.update'),
(209, 'Conveyanceallowancepayment Destroy', 'Conveyanceallowancepayment', 'admin.conveyanceallowancepayment.destroy'),
(210, 'Expensecategory Index', 'Expensecategory', 'admin.expensecategory.index'),
(211, 'Expensecategory Create', 'Expensecategory', 'admin.expensecategory.create'),
(212, 'Expensecategory Store', 'Expensecategory', 'admin.expensecategory.store'),
(213, 'Expensecategory Show', 'Expensecategory', 'admin.expensecategory.show'),
(214, 'Expensecategory Edit', 'Expensecategory', 'admin.expensecategory.edit'),
(215, 'Expensecategory Update', 'Expensecategory', 'admin.expensecategory.update'),
(216, 'Expensecategory Destroy', 'Expensecategory', 'admin.expensecategory.destroy'),
(217, 'Expense Index', 'Expense', 'admin.expense.index'),
(218, 'Expense Create', 'Expense', 'admin.expense.create'),
(219, 'Expense Store', 'Expense', 'admin.expense.store'),
(220, 'Expense Show', 'Expense', 'admin.expense.show'),
(221, 'Expense Edit', 'Expense', 'admin.expense.edit'),
(222, 'Expense Update', 'Expense', 'admin.expense.update'),
(223, 'Expense Destroy', 'Expense', 'admin.expense.destroy'),
(231, 'Expensepaymenthistory Index', 'Expensepaymenthistory', 'admin.expensepaymenthistory.index'),
(232, 'Expensepaymenthistory Create', 'Expensepaymenthistory', 'admin.expensepaymenthistory.create'),
(233, 'Expensepaymenthistory Store', 'Expensepaymenthistory', 'admin.expensepaymenthistory.store'),
(234, 'Expensepaymenthistory Show', 'Expensepaymenthistory', 'admin.expensepaymenthistory.show'),
(235, 'Expensepaymenthistory Edit', 'Expensepaymenthistory', 'admin.expensepaymenthistory.edit'),
(236, 'Expensepaymenthistory Update', 'Expensepaymenthistory', 'admin.expensepaymenthistory.update'),
(237, 'Expensepaymenthistory Destroy', 'Expensepaymenthistory', 'admin.expensepaymenthistory.destroy'),
(238, 'Attendance Index', 'Attendance', 'admin.attendance.index'),
(239, 'Attendance Create', 'Attendance', 'admin.attendance.create'),
(240, 'Attendance Store', 'Attendance', 'admin.attendance.store'),
(241, 'Attendance Show', 'Attendance', 'admin.attendance.show'),
(242, 'Attendance Edit', 'Attendance', 'admin.attendance.edit'),
(243, 'Attendance Update', 'Attendance', 'admin.attendance.update'),
(244, 'Attendance Destroy', 'Attendance', 'admin.attendance.destroy'),
(245, 'Paymentmethod Index', 'Paymentmethod', 'admin.paymentmethod.index'),
(246, 'Paymentmethod Create', 'Paymentmethod', 'admin.paymentmethod.create'),
(247, 'Paymentmethod Store', 'Paymentmethod', 'admin.paymentmethod.store'),
(248, 'Paymentmethod Show', 'Paymentmethod', 'admin.paymentmethod.show'),
(249, 'Paymentmethod Edit', 'Paymentmethod', 'admin.paymentmethod.edit'),
(250, 'Paymentmethod Update', 'Paymentmethod', 'admin.paymentmethod.update'),
(251, 'Paymentmethod Destroy', 'Paymentmethod', 'admin.paymentmethod.destroy'),
(252, 'Account Index', 'Account', 'admin.account.index'),
(253, 'Account Create', 'Account', 'admin.account.create'),
(254, 'Account Store', 'Account', 'admin.account.store'),
(255, 'Account Show', 'Account', 'admin.account.show'),
(256, 'Account Edit', 'Account', 'admin.account.edit'),
(257, 'Account Update', 'Account', 'admin.account.update'),
(258, 'Account Destroy', 'Account', 'admin.account.destroy'),
(259, 'Deposit Index', 'Deposit', 'admin.deposit.index'),
(260, 'Deposit Create', 'Deposit', 'admin.deposit.create'),
(261, 'Deposit Store', 'Deposit', 'admin.deposit.store'),
(262, 'Deposit Show', 'Deposit', 'admin.deposit.show'),
(263, 'Deposit Edit', 'Deposit', 'admin.deposit.edit'),
(264, 'Deposit Update', 'Deposit', 'admin.deposit.update'),
(265, 'Deposit Destroy', 'Deposit', 'admin.deposit.destroy'),
(266, 'Withdrawal Index', 'Withdrawal', 'admin.withdrawal.index'),
(267, 'Withdrawal Create', 'Withdrawal', 'admin.withdrawal.create'),
(268, 'Withdrawal Store', 'Withdrawal', 'admin.withdrawal.store'),
(269, 'Withdrawal Show', 'Withdrawal', 'admin.withdrawal.show'),
(270, 'Withdrawal Edit', 'Withdrawal', 'admin.withdrawal.edit'),
(271, 'Withdrawal Update', 'Withdrawal', 'admin.withdrawal.update'),
(272, 'Withdrawal Destroy', 'Withdrawal', 'admin.withdrawal.destroy'),
(273, 'Moduletype Index', 'Moduletype', 'admin.moduletype.index'),
(274, 'Moduletype Create', 'Moduletype', 'admin.moduletype.create'),
(275, 'Moduletype Store', 'Moduletype', 'admin.moduletype.store'),
(276, 'Moduletype Show', 'Moduletype', 'admin.moduletype.show'),
(277, 'Moduletype Edit', 'Moduletype', 'admin.moduletype.edit'),
(278, 'Moduletype Update', 'Moduletype', 'admin.moduletype.update'),
(279, 'Moduletype Destroy', 'Moduletype', 'admin.moduletype.destroy'),
(280, 'Transactionhistory Index', 'Transactionhistory', 'admin.transactionhistory.index'),
(287, 'Accounttransfer Index', 'Accounttransfer', 'admin.accounttransfer.index'),
(288, 'Accounttransfer Create', 'Accounttransfer', 'admin.accounttransfer.create'),
(289, 'Accounttransfer Store', 'Accounttransfer', 'admin.accounttransfer.store'),
(290, 'Accounttransfer Show', 'Accounttransfer', 'admin.accounttransfer.show'),
(291, 'Accounttransfer Edit', 'Accounttransfer', 'admin.accounttransfer.edit'),
(292, 'Accounttransfer Update', 'Accounttransfer', 'admin.accounttransfer.update'),
(293, 'Accounttransfer Destroy', 'Accounttransfer', 'admin.accounttransfer.destroy'),
(294, 'Customeradvance Index', 'Customeradvance', 'admin.customeradvance.index'),
(295, 'Customeradvance Create', 'Customeradvance', 'admin.customeradvance.create'),
(296, 'Customeradvance Store', 'Customeradvance', 'admin.customeradvance.store'),
(297, 'Customeradvance Show', 'Customeradvance', 'admin.customeradvance.show'),
(298, 'Customeradvance Edit', 'Customeradvance', 'admin.customeradvance.edit'),
(299, 'Customeradvance Update', 'Customeradvance', 'admin.customeradvance.update'),
(300, 'Customeradvance Destroy', 'Customeradvance', 'admin.customeradvance.destroy'),
(301, 'Supplieradvance Index', 'Supplieradvance', 'admin.supplieradvance.index'),
(302, 'Supplieradvance Create', 'Supplieradvance', 'admin.supplieradvance.create'),
(303, 'Supplieradvance Store', 'Supplieradvance', 'admin.supplieradvance.store'),
(304, 'Supplieradvance Show', 'Supplieradvance', 'admin.supplieradvance.show'),
(305, 'Supplieradvance Edit', 'Supplieradvance', 'admin.supplieradvance.edit'),
(306, 'Supplieradvance Update', 'Supplieradvance', 'admin.supplieradvance.update'),
(307, 'Supplieradvance Destroy', 'Supplieradvance', 'admin.supplieradvance.destroy'),
(308, 'Customerduepayment Index', 'Customerduepayment', 'admin.customerduepayment.index'),
(309, 'Customerduepayment Create', 'Customerduepayment', 'admin.customerduepayment.create'),
(310, 'Customerduepayment Store', 'Customerduepayment', 'admin.customerduepayment.store'),
(311, 'Customerduepayment Show', 'Customerduepayment', 'admin.customerduepayment.show'),
(312, 'Customerduepayment Edit', 'Customerduepayment', 'admin.customerduepayment.edit'),
(313, 'Customerduepayment Update', 'Customerduepayment', 'admin.customerduepayment.update'),
(314, 'Customerduepayment Destroy', 'Customerduepayment', 'admin.customerduepayment.destroy'),
(315, 'Supplierduepayment Index', 'Supplierduepayment', 'admin.supplierduepayment.index'),
(316, 'Supplierduepayment Create', 'Supplierduepayment', 'admin.supplierduepayment.create'),
(317, 'Supplierduepayment Store', 'Supplierduepayment', 'admin.supplierduepayment.store'),
(318, 'Supplierduepayment Show', 'Supplierduepayment', 'admin.supplierduepayment.show'),
(319, 'Supplierduepayment Edit', 'Supplierduepayment', 'admin.supplierduepayment.edit'),
(320, 'Supplierduepayment Update', 'Supplierduepayment', 'admin.supplierduepayment.update'),
(321, 'Supplierduepayment Destroy', 'Supplierduepayment', 'admin.supplierduepayment.destroy'),
(322, 'Cashadvance Index', 'Cashadvance', 'admin.cashadvance.index'),
(323, 'Cashadvance Create', 'Cashadvance', 'admin.cashadvance.create'),
(324, 'Cashadvance Store', 'Cashadvance', 'admin.cashadvance.store'),
(325, 'Cashadvance Show', 'Cashadvance', 'admin.cashadvance.show'),
(326, 'Cashadvance Edit', 'Cashadvance', 'admin.cashadvance.edit'),
(327, 'Cashadvance Update', 'Cashadvance', 'admin.cashadvance.update'),
(328, 'Cashadvance Destroy', 'Cashadvance', 'admin.cashadvance.destroy'),
(329, 'Cashadvance Print', 'Cashadvance', 'admin.cashadvance.print'),
(330, 'Depositcashadvance Index', 'Depositcashadvance', 'admin.depositcashadvance.index'),
(331, 'Depositcashadvance Create', 'Depositcashadvance', 'admin.depositcashadvance.create'),
(332, 'Depositcashadvance Store', 'Depositcashadvance', 'admin.depositcashadvance.store'),
(333, 'Depositcashadvance Show', 'Depositcashadvance', 'admin.depositcashadvance.show'),
(334, 'Depositcashadvance Edit', 'Depositcashadvance', 'admin.depositcashadvance.edit'),
(335, 'Depositcashadvance Update', 'Depositcashadvance', 'admin.depositcashadvance.update'),
(336, 'Depositcashadvance Destroy', 'Depositcashadvance', 'admin.depositcashadvance.destroy'),
(337, 'Returncashadvance Index', 'Returncashadvance', 'admin.returncashadvance.index'),
(338, 'Returncashadvance Create', 'Returncashadvance', 'admin.returncashadvance.create'),
(339, 'Returncashadvance Store', 'Returncashadvance', 'admin.returncashadvance.store'),
(340, 'Returncashadvance Show', 'Returncashadvance', 'admin.returncashadvance.show'),
(341, 'Returncashadvance Edit', 'Returncashadvance', 'admin.returncashadvance.edit'),
(342, 'Returncashadvance Update', 'Returncashadvance', 'admin.returncashadvance.update'),
(343, 'Returncashadvance Destroy', 'Returncashadvance', 'admin.returncashadvance.destroy'),
(344, 'Officialloan Index', 'Officialloan', 'admin.officialloan.index'),
(345, 'Officialloan Create', 'Officialloan', 'admin.officialloan.create'),
(346, 'Officialloan Store', 'Officialloan', 'admin.officialloan.store'),
(347, 'Officialloan Show', 'Officialloan', 'admin.officialloan.show'),
(348, 'Officialloan Edit', 'Officialloan', 'admin.officialloan.edit'),
(349, 'Officialloan Update', 'Officialloan', 'admin.officialloan.update'),
(350, 'Officialloan Destroy', 'Officialloan', 'admin.officialloan.destroy'),
(351, 'Officialloanpayment Index', 'Officialloanpayment', 'admin.officialloanpayment.index'),
(352, 'Officialloanpayment Create', 'Officialloanpayment', 'admin.officialloanpayment.create'),
(353, 'Officialloanpayment Store', 'Officialloanpayment', 'admin.officialloanpayment.store'),
(354, 'Officialloanpayment Show', 'Officialloanpayment', 'admin.officialloanpayment.show'),
(355, 'Officialloanpayment Edit', 'Officialloanpayment', 'admin.officialloanpayment.edit'),
(356, 'Officialloanpayment Update', 'Officialloanpayment', 'admin.officialloanpayment.update'),
(357, 'Officialloanpayment Destroy', 'Officialloanpayment', 'admin.officialloanpayment.destroy'),
(358, 'Customerloan Index', 'Customerloan', 'admin.customerloan.index'),
(359, 'Customerloan Create', 'Customerloan', 'admin.customerloan.create'),
(360, 'Customerloan Store', 'Customerloan', 'admin.customerloan.store'),
(361, 'Customerloan Show', 'Customerloan', 'admin.customerloan.show'),
(362, 'Customerloan Edit', 'Customerloan', 'admin.customerloan.edit'),
(363, 'Customerloan Update', 'Customerloan', 'admin.customerloan.update'),
(364, 'Customerloan Destroy', 'Customerloan', 'admin.customerloan.destroy'),
(365, 'Customerloanpayment Index', 'Customerloanpayment', 'admin.customerloanpayment.index'),
(366, 'Customerloanpayment Create', 'Customerloanpayment', 'admin.customerloanpayment.create'),
(367, 'Customerloanpayment Store', 'Customerloanpayment', 'admin.customerloanpayment.store'),
(368, 'Customerloanpayment Show', 'Customerloanpayment', 'admin.customerloanpayment.show'),
(369, 'Customerloanpayment Edit', 'Customerloanpayment', 'admin.customerloanpayment.edit'),
(370, 'Customerloanpayment Update', 'Customerloanpayment', 'admin.customerloanpayment.update'),
(371, 'Customerloanpayment Destroy', 'Customerloanpayment', 'admin.customerloanpayment.destroy'),
(372, 'Serviceinvoice Index', 'Serviceinvoice', 'admin.serviceinvoice.index'),
(373, 'Serviceinvoice Create', 'Serviceinvoice', 'admin.serviceinvoice.create'),
(374, 'Serviceinvoice Store', 'Serviceinvoice', 'admin.serviceinvoice.store'),
(375, 'Serviceinvoice Show', 'Serviceinvoice', 'admin.serviceinvoice.show'),
(376, 'Serviceinvoice Edit', 'Serviceinvoice', 'admin.serviceinvoice.edit'),
(377, 'Serviceinvoice Update', 'Serviceinvoice', 'admin.serviceinvoice.update'),
(378, 'Serviceinvoice Destroy', 'Serviceinvoice', 'admin.serviceinvoice.destroy'),
(379, 'Serviceinvoice Print', 'Serviceinvoice', 'admin.serviceinvoice.print'),
(380, 'Serviceinvoicepayment Index', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.index'),
(381, 'Serviceinvoicepayment Create', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.create'),
(382, 'Serviceinvoicepayment Store', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.store'),
(383, 'Serviceinvoicepayment Show', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.show'),
(384, 'Serviceinvoicepayment Edit', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.edit'),
(385, 'Serviceinvoicepayment Update', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.update'),
(386, 'Serviceinvoicepayment Destroy', 'Serviceinvoicepayment', 'admin.serviceinvoicepayment.destroy'),
(387, 'Productcategory Index', 'Productcategory', 'admin.productcategory.index'),
(388, 'Productcategory Create', 'Productcategory', 'admin.productcategory.create'),
(389, 'Productcategory Store', 'Productcategory', 'admin.productcategory.store'),
(390, 'Productcategory Show', 'Productcategory', 'admin.productcategory.show'),
(391, 'Productcategory Edit', 'Productcategory', 'admin.productcategory.edit'),
(392, 'Productcategory Update', 'Productcategory', 'admin.productcategory.update'),
(393, 'Productcategory Destroy', 'Productcategory', 'admin.productcategory.destroy'),
(394, 'Productbrand Index', 'Productbrand', 'admin.productbrand.index'),
(395, 'Productbrand Create', 'Productbrand', 'admin.productbrand.create'),
(396, 'Productbrand Store', 'Productbrand', 'admin.productbrand.store'),
(397, 'Productbrand Show', 'Productbrand', 'admin.productbrand.show'),
(398, 'Productbrand Edit', 'Productbrand', 'admin.productbrand.edit'),
(399, 'Productbrand Update', 'Productbrand', 'admin.productbrand.update'),
(400, 'Productbrand Destroy', 'Productbrand', 'admin.productbrand.destroy'),
(401, 'Product Index', 'Product', 'admin.product.index'),
(402, 'Product Create', 'Product', 'admin.product.create'),
(403, 'Product Store', 'Product', 'admin.product.store'),
(404, 'Product Show', 'Product', 'admin.product.show'),
(405, 'Product Edit', 'Product', 'admin.product.edit'),
(406, 'Product Update', 'Product', 'admin.product.update'),
(407, 'Product Destroy', 'Product', 'admin.product.destroy'),
(408, 'Product Upload', 'Product', 'admin.product.upload'),
(409, 'Productstock Index', 'Productstock', 'admin.productstock.index'),
(410, 'Productstock Create', 'Productstock', 'admin.productstock.create'),
(411, 'Productstock Store', 'Productstock', 'admin.productstock.store'),
(412, 'Productstock Show', 'Productstock', 'admin.productstock.show'),
(413, 'Productstock Edit', 'Productstock', 'admin.productstock.edit'),
(414, 'Productstock Update', 'Productstock', 'admin.productstock.update'),
(415, 'Productstock Destroy', 'Productstock', 'admin.productstock.destroy'),
(416, 'Productdamage Index', 'Productdamage', 'admin.productdamage.index'),
(417, 'Productdamage Create', 'Productdamage', 'admin.productdamage.create'),
(418, 'Productdamage Store', 'Productdamage', 'admin.productdamage.store'),
(419, 'Productdamage Show', 'Productdamage', 'admin.productdamage.show'),
(420, 'Productdamage Edit', 'Productdamage', 'admin.productdamage.edit'),
(421, 'Productdamage Update', 'Productdamage', 'admin.productdamage.update'),
(422, 'Productdamage Destroy', 'Productdamage', 'admin.productdamage.destroy'),
(423, 'Stock Index', 'Stock', 'admin.stock.index'),
(424, 'Stock Create', 'Stock', 'admin.stock.create'),
(425, 'Stock Store', 'Stock', 'admin.stock.store'),
(426, 'Stock Show', 'Stock', 'admin.stock.show'),
(427, 'Stock Edit', 'Stock', 'admin.stock.edit'),
(428, 'Stock Update', 'Stock', 'admin.stock.update'),
(429, 'Stock Destroy', 'Stock', 'admin.stock.destroy'),
(430, 'Warehouse Index', 'Warehouse', 'admin.warehouse.index'),
(431, 'Warehouse Create', 'Warehouse', 'admin.warehouse.create'),
(432, 'Warehouse Store', 'Warehouse', 'admin.warehouse.store'),
(433, 'Warehouse Show', 'Warehouse', 'admin.warehouse.show'),
(434, 'Warehouse Edit', 'Warehouse', 'admin.warehouse.edit'),
(435, 'Warehouse Update', 'Warehouse', 'admin.warehouse.update'),
(436, 'Warehouse Destroy', 'Warehouse', 'admin.warehouse.destroy'),
(444, 'Country Index', 'Country', 'admin.country.index'),
(445, 'Country Create', 'Country', 'admin.country.create'),
(446, 'Country Store', 'Country', 'admin.country.store'),
(447, 'Country Show', 'Country', 'admin.country.show'),
(448, 'Country Edit', 'Country', 'admin.country.edit'),
(449, 'Country Update', 'Country', 'admin.country.update'),
(450, 'Country Destroy', 'Country', 'admin.country.destroy'),
(451, 'Asset Index', 'Asset', 'admin.asset.index'),
(452, 'Asset Create', 'Asset', 'admin.asset.create'),
(453, 'Asset Store', 'Asset', 'admin.asset.store'),
(454, 'Asset Show', 'Asset', 'admin.asset.show'),
(455, 'Asset Edit', 'Asset', 'admin.asset.edit'),
(456, 'Asset Update', 'Asset', 'admin.asset.update'),
(457, 'Asset Destroy', 'Asset', 'admin.asset.destroy'),
(458, 'Customer Due Payment', 'Customer', 'admin.customer.due.payment'),
(460, 'Dashboard', 'Dashboard', 'admin.dashboard'),
(461, 'Order Reset', 'Order', 'admin.order.reset'),
(462, 'Account Reset', 'Account', 'admin.account.reset'),
(463, 'Notifications', 'Notifications', 'admin.notifications'),
(464, 'Notification Read', 'Notification', 'admin.notification.read'),
(465, 'Notifications Readall', 'Notifications', 'admin.notifications.readAll'),
(466, 'Staff Index', 'Staff', 'admin.staff.index'),
(467, 'Staff Save', 'Staff', 'admin.staff.save'),
(468, 'Staff Status', 'Staff', 'admin.staff.status'),
(469, 'Staff Login', 'Staff', 'admin.staff.login'),
(470, 'Roles Index', 'Roles', 'admin.roles.index'),
(471, 'Roles Add', 'Roles', 'admin.roles.add'),
(472, 'Roles Edit', 'Roles', 'admin.roles.edit'),
(473, 'Roles Save', 'Roles', 'admin.roles.save'),
(474, 'Suppliers All', 'Suppliers', 'admin.suppliers.all'),
(475, 'Suppliers Create', 'Suppliers', 'admin.suppliers.create'),
(476, 'Suppliers Store', 'Suppliers', 'admin.suppliers.store'),
(477, 'Suppliers Active', 'Suppliers', 'admin.suppliers.active'),
(478, 'Suppliers Banned', 'Suppliers', 'admin.suppliers.banned'),
(479, 'Suppliers Detail', 'Suppliers', 'admin.suppliers.detail'),
(480, 'Suppliers Update', 'Suppliers', 'admin.suppliers.update'),
(481, 'Suppliers Statement', 'Suppliers', 'admin.suppliers.statement'),
(482, 'Suppliers Notification Single', 'Suppliers', 'admin.suppliers.notification.single'),
(483, 'Suppliers Notification Single Send', 'Suppliers', 'admin.suppliers.notification.single.send'),
(484, 'Suppliers Login', 'Suppliers', 'admin.suppliers.login'),
(485, 'Suppliers Status', 'Suppliers', 'admin.suppliers.status'),
(486, 'Suppliers Notification All', 'Suppliers', 'admin.suppliers.notification.all'),
(487, 'Suppliers Notification All Send', 'Suppliers', 'admin.suppliers.notification.all.send'),
(488, 'Suppliers List', 'Suppliers', 'admin.suppliers.list'),
(489, 'Suppliers Notification Log', 'Suppliers', 'admin.suppliers.notification.log'),
(490, 'Customers All', 'Customers', 'admin.customers.all'),
(491, 'Customers Create', 'Customers', 'admin.customers.create'),
(492, 'Customers Store', 'Customers', 'admin.customers.store'),
(493, 'Customers Active', 'Customers', 'admin.customers.active'),
(494, 'Customers Banned', 'Customers', 'admin.customers.banned'),
(495, 'Customers Statement', 'Customers', 'admin.customers.statement'),
(496, 'Customers Delete', 'Customers', 'admin.customers.delete'),
(497, 'Customers Detail', 'Customers', 'admin.customers.detail'),
(498, 'Customers Update', 'Customers', 'admin.customers.update'),
(499, 'Customers Notification Single', 'Customers', 'admin.customers.notification.single'),
(500, 'Customers Notification Single Send', 'Customers', 'admin.customers.notification.single.send'),
(501, 'Customers Login', 'Customers', 'admin.customers.login'),
(502, 'Customers Status', 'Customers', 'admin.customers.status'),
(503, 'Customers Notification All', 'Customers', 'admin.customers.notification.all'),
(504, 'Customers Notification All Send', 'Customers', 'admin.customers.notification.all.send'),
(505, 'Customers List', 'Customers', 'admin.customers.list'),
(506, 'Customers Notification Log', 'Customers', 'admin.customers.notification.log'),
(507, 'Support Index', 'Support', 'admin.support.index'),
(508, 'Support Create', 'Support', 'admin.support.create'),
(509, 'Support Pending', 'Support', 'admin.support.pending'),
(510, 'Support Closed', 'Support', 'admin.support.closed'),
(511, 'Support Answered', 'Support', 'admin.support.answered'),
(512, 'Support View', 'Support', 'admin.support.view'),
(513, 'Support Reply', 'Support', 'admin.support.reply'),
(514, 'Support Close', 'Support', 'admin.support.close'),
(515, 'Support Download', 'Support', 'admin.support.download'),
(516, 'Support Delete', 'Support', 'admin.support.delete'),
(517, 'Subscriber Index', 'Subscriber', 'admin.subscriber.index'),
(518, 'Subscriber Send Email', 'Subscriber', 'admin.subscriber.send.email'),
(519, 'Subscriber Remove', 'Subscriber', 'admin.subscriber.remove'),
(520, 'Subscriber Send Email Submit', 'Subscriber', 'admin.subscriber.send.email.submit'),
(521, 'Setting Index', 'Setting', 'admin.setting.index'),
(522, 'Setting Update', 'Setting', 'admin.setting.update'),
(523, 'Setting System Configuration', 'Setting', 'admin.setting.system.configuration'),
(524, 'Setting System Configuration Submit', 'Setting', 'admin.setting.system.configuration.submit'),
(525, 'Setting Logo Icon', 'Setting', 'admin.setting.logo.icon'),
(526, 'Setting Logo Icon Update', 'Setting', 'admin.setting.logo.icon.update'),
(527, 'Setting Custom Css', 'Setting', 'admin.setting.custom.css'),
(528, 'Setting Custom Css Submit', 'Setting', 'admin.setting.custom.css.submit'),
(529, 'Setting Cookie', 'Setting', 'admin.setting.cookie'),
(530, 'Setting Cookie Submit', 'Setting', 'admin.setting.cookie.submit'),
(531, 'Maintenance Mode', 'Maintenance', 'admin.maintenance.mode'),
(532, 'Maintenance Mode Submit', 'Maintenance', 'admin.maintenance.mode.submit'),
(533, 'Extensions Index', 'Extensions', 'admin.extensions.index'),
(534, 'Extensions Update', 'Extensions', 'admin.extensions.update'),
(535, 'Extensions Status', 'Extensions', 'admin.extensions.status'),
(536, 'Language Manage', 'Language', 'admin.language.manage'),
(537, 'Language Manage Store', 'Language', 'admin.language.manage.store'),
(538, 'Language Manage Delete', 'Language', 'admin.language.manage.delete'),
(539, 'Language Manage Update', 'Language', 'admin.language.manage.update'),
(540, 'Language Key', 'Language', 'admin.language.key'),
(541, 'Language Import Lang', 'Language', 'admin.language.import.lang'),
(542, 'Language Store Key', 'Language', 'admin.language.store.key'),
(543, 'Language Delete Key', 'Language', 'admin.language.delete.key'),
(544, 'Language Update Key', 'Language', 'admin.language.update.key'),
(545, 'Language Get Key', 'Language', 'admin.language.get.key'),
(546, 'Frontend Sections', 'Frontend', 'admin.frontend.sections'),
(547, 'Frontend Sections Content', 'Frontend', 'admin.frontend.sections.content'),
(548, 'Frontend Sections Element', 'Frontend', 'admin.frontend.sections.element'),
(549, 'Frontend Remove', 'Frontend', 'admin.frontend.remove'),
(550, 'Frontend Manage Pages', 'Frontend', 'admin.frontend.manage.pages'),
(551, 'Frontend Manage Pages Save', 'Frontend', 'admin.frontend.manage.pages.save'),
(552, 'Frontend Manage Pages Update', 'Frontend', 'admin.frontend.manage.pages.update'),
(553, 'Frontend Manage Pages Delete', 'Frontend', 'admin.frontend.manage.pages.delete'),
(554, 'Frontend Manage Section', 'Frontend', 'admin.frontend.manage.section'),
(555, 'Frontend Manage Section Update', 'Frontend', 'admin.frontend.manage.section.update'),
(556, 'Seo', 'Seo', 'admin.seo'),
(557, 'Frontend Templates', 'Frontend', 'admin.frontend.templates'),
(558, 'Frontend Templates Active', 'Frontend', 'admin.frontend.templates.active'),
(559, 'Setting Notification Global', 'Setting', 'admin.setting.notification.global'),
(560, 'Setting Notification Global Update', 'Setting', 'admin.setting.notification.global.update'),
(561, 'Setting Notification Templates', 'Setting', 'admin.setting.notification.templates'),
(562, 'Setting Notification Template Edit', 'Setting', 'admin.setting.notification.template.edit'),
(563, 'Setting Notification Template Update', 'Setting', 'admin.setting.notification.template.update'),
(564, 'Setting Notification Email', 'Setting', 'admin.setting.notification.email'),
(565, 'Setting Notification Email Update', 'Setting', 'admin.setting.notification.email.update'),
(566, 'Setting Notification Email Test', 'Setting', 'admin.setting.notification.email.test'),
(567, 'Setting Notification Sms', 'Setting', 'admin.setting.notification.sms'),
(568, 'Setting Notification Sms Update', 'Setting', 'admin.setting.notification.sms.update'),
(569, 'Setting Notification Sms Test', 'Setting', 'admin.setting.notification.sms.test'),
(570, 'Reports Profitloss', 'Reports', 'admin.reports.profitloss'),
(571, 'Reports Purchasesell', 'Reports', 'admin.reports.purchasesell'),
(572, 'Reports Customersupplier', 'Reports', 'admin.reports.customersupplier'),
(573, 'Reports Stockreport', 'Reports', 'admin.reports.stockreport'),
(574, 'Reports Stockadjustment', 'Reports', 'admin.reports.stockadjustment'),
(575, 'Reports Productpurchasereport', 'Reports', 'admin.reports.productpurchasereport'),
(576, 'Reports Productsalesreport', 'Reports', 'admin.reports.productsalesreport'),
(577, 'Reports Expensereport', 'Reports', 'admin.reports.expensereport'),
(578, 'Reports Registerreport', 'Reports', 'admin.reports.registerreport'),
(579, 'Send Mail Index', 'Send Mail', 'admin.send-mail.index'),
(580, 'Send Mail Group', 'Send Mail', 'admin.send-mail.group'),
(581, 'Send Mail Send Email', 'Send Mail', 'admin.send-mail.send.email'),
(582, 'Send Mail Send Sms', 'Send Mail', 'admin.send-mail.send.sms'),
(583, 'Send Mail Mail History', 'Send Mail', 'admin.send-mail.mail.history'),
(584, 'General Messaging Sendmessage', 'General Messaging', 'admin.general-messaging.sendmessage'),
(585, 'Supplier Messaging Sendmessage', 'Supplier', 'admin.supplier.messaging.sendmessage'),
(586, 'Sms History', 'Sms', 'admin.sms.history'),
(587, 'Sms Send General Message', 'Sms', 'admin.sms.send.general.message'),
(588, 'Sms Send Supplier Message', 'Sms', 'admin.sms.send.supplier.message'),
(589, 'Mail Sendmail', 'Mail', 'admin.mail.sendmail'),
(590, 'Mail Send General Mail', 'Mail', 'admin.mail.send.general.mail'),
(591, 'Mail Send Group Mail', 'Mail', 'admin.mail.send.group.mail'),
(592, 'Domainconfig Index', 'Domainconfig', 'admin.domainconfig.index'),
(593, 'Domainconfig Create', 'Domainconfig', 'admin.domainconfig.create'),
(594, 'Domainconfig Store', 'Domainconfig', 'admin.domainconfig.store'),
(595, 'Domainconfig Show', 'Domainconfig', 'admin.domainconfig.show'),
(596, 'Domainconfig Edit', 'Domainconfig', 'admin.domainconfig.edit'),
(597, 'Domainconfig Update', 'Domainconfig', 'admin.domainconfig.update'),
(598, 'Domainconfig Destroy', 'Domainconfig', 'admin.domainconfig.destroy'),
(599, 'Smsconfig Index', 'Smsconfig', 'admin.smsconfig.index'),
(600, 'Smsconfig Create', 'Smsconfig', 'admin.smsconfig.create'),
(601, 'Smsconfig Store', 'Smsconfig', 'admin.smsconfig.store'),
(602, 'Smsconfig Show', 'Smsconfig', 'admin.smsconfig.show'),
(603, 'Smsconfig Edit', 'Smsconfig', 'admin.smsconfig.edit'),
(604, 'Smsconfig Update', 'Smsconfig', 'admin.smsconfig.update'),
(605, 'Smsconfig Destroy', 'Smsconfig', 'admin.smsconfig.destroy'),
(606, 'Setting Sms', 'Setting', 'admin.setting.sms'),
(607, 'Setting Edit Sms', 'Setting', 'admin.setting.edit.sms'),
(608, 'Setting Store Sms', 'Setting', 'admin.setting.store.sms'),
(609, 'Setting Email', 'Setting', 'admin.setting.email'),
(610, 'Setting Createemail', 'Setting', 'admin.setting.createEmail'),
(611, 'Setting Storeemail', 'Setting', 'admin.setting.storeEmail'),
(612, 'Setting Edit Email', 'Setting', 'admin.setting.edit.email'),
(613, 'Setting Store Email', 'Setting', 'admin.setting.store.email'),
(614, 'Quotation Approve', 'Quotation', 'admin.quotation.approve'),
(615, 'Quotation Reject', 'Quotation', 'admin.quotation.reject'),
(616, 'Requisition Approve', 'Requisition', 'admin.requisition.approve'),
(617, 'Requisition Reject', 'Requisition', 'admin.requisition.reject'),
(618, 'Expense Approve', 'Expense', 'admin.expense.approve'),
(619, 'Expense Reject', 'Expense', 'admin.expense.reject'),
(620, 'Serviceinvoice Approve', 'Serviceinvoice', 'admin.serviceinvoice.approve'),
(621, 'Serviceinvoice Reject', 'Serviceinvoice', 'admin.serviceinvoice.reject'),
(622, 'Festivalbonus Index', 'Festivalbonus', 'admin.festivalbonus.index'),
(623, 'Festivalbonus Create', 'Festivalbonus', 'admin.festivalbonus.create'),
(624, 'Festivalbonus Store', 'Festivalbonus', 'admin.festivalbonus.store'),
(625, 'Festivalbonus Show', 'Festivalbonus', 'admin.festivalbonus.show'),
(626, 'Festivalbonus Edit', 'Festivalbonus', 'admin.festivalbonus.edit'),
(627, 'Festivalbonus Update', 'Festivalbonus', 'admin.festivalbonus.update'),
(628, 'Festivalbonus Destroy', 'Festivalbonus', 'admin.festivalbonus.destroy'),
(629, 'Festivalbonus Generate', 'Festivalbonus', 'admin.festivalbonus.generate'),
(630, 'Festivalbonusdetail Index', 'Festivalbonusdetail', 'admin.festivalbonusdetail.index'),
(631, 'Festivalbonusdetail Edit', 'Festivalbonusdetail', 'admin.festivalbonusdetail.edit'),
(632, 'Festivalbonusdetail Update', 'Festivalbonusdetail', 'admin.festivalbonusdetail.update'),
(633, 'Festivalbonusdetail Destroy', 'Festivalbonusdetail', 'admin.festivalbonusdetail.destroy'),
(634, 'Festivalbonuspayment Index', 'Festivalbonuspayment', 'admin.festivalbonuspayment.index'),
(635, 'Festivalbonuspayment Create', 'Festivalbonuspayment', 'admin.festivalbonuspayment.create'),
(636, 'Festivalbonuspayment Store', 'Festivalbonuspayment', 'admin.festivalbonuspayment.store'),
(637, 'Festivalbonuspayment Edit', 'Festivalbonuspayment', 'admin.festivalbonuspayment.edit'),
(638, 'Festivalbonuspayment Update', 'Festivalbonuspayment', 'admin.festivalbonuspayment.update'),
(639, 'Festivalbonuspayment Destroy', 'Festivalbonuspayment', 'admin.festivalbonuspayment.destroy'),
(640, 'Festivalbonuspayment Multiple', 'Festivalbonuspayment', 'admin.festivalbonuspayment.multiple'),
(641, 'Loanreturn Index', 'Loanreturn', 'admin.loanreturn.index'),
(642, 'Loanreturn Create', 'Loanreturn', 'admin.loanreturn.create'),
(643, 'Loanreturn Store', 'Loanreturn', 'admin.loanreturn.store'),
(644, 'Loanreturn Show', 'Loanreturn', 'admin.loanreturn.show'),
(645, 'Loanreturn Edit', 'Loanreturn', 'admin.loanreturn.edit'),
(646, 'Loanreturn Update', 'Loanreturn', 'admin.loanreturn.update'),
(647, 'Loanreturn Destroy', 'Loanreturn', 'admin.loanreturn.destroy'),
(648, 'Arrearsalary Index', 'Arrearsalary', 'admin.arrearsalary.index'),
(649, 'Arrearsalary Create', 'Arrearsalary', 'admin.arrearsalary.create'),
(650, 'Arrearsalary Store', 'Arrearsalary', 'admin.arrearsalary.store'),
(651, 'Arrearsalary Show', 'Arrearsalary', 'admin.arrearsalary.show'),
(652, 'Arrearsalary Edit', 'Arrearsalary', 'admin.arrearsalary.edit'),
(653, 'Arrearsalary Update', 'Arrearsalary', 'admin.arrearsalary.update'),
(654, 'Arrearsalary Destroy', 'Arrearsalary', 'admin.arrearsalary.destroy'),
(655, 'Overtimeallowance Index', 'Overtimeallowance', 'admin.overtimeallowance.index'),
(656, 'Overtimeallowance Create', 'Overtimeallowance', 'admin.overtimeallowance.create'),
(657, 'Overtimeallowance Store', 'Overtimeallowance', 'admin.overtimeallowance.store'),
(658, 'Overtimeallowance Show', 'Overtimeallowance', 'admin.overtimeallowance.show'),
(659, 'Overtimeallowance Edit', 'Overtimeallowance', 'admin.overtimeallowance.edit'),
(660, 'Overtimeallowance Update', 'Overtimeallowance', 'admin.overtimeallowance.update'),
(661, 'Overtimeallowance Destroy', 'Overtimeallowance', 'admin.overtimeallowance.destroy'),
(662, 'Salaryincrement Index', 'Salaryincrement', 'admin.salaryincrement.index'),
(663, 'Salaryincrement Create', 'Salaryincrement', 'admin.salaryincrement.create'),
(664, 'Salaryincrement Store', 'Salaryincrement', 'admin.salaryincrement.store'),
(665, 'Salaryincrement Show', 'Salaryincrement', 'admin.salaryincrement.show'),
(666, 'Salaryincrement Destroy', 'Salaryincrement', 'admin.salaryincrement.destroy'),
(667, 'Payslip Index', 'Payslip', 'admin.payslip.index'),
(668, 'Payslip Print', 'Payslip', 'admin.payslip.print'),
(669, 'Payslip Single', 'Payslip', 'admin.payslip.single'),
(670, 'Providentfund Index', 'Providentfund', 'admin.providentfund.index'),
(671, 'Providentfund Members', 'Providentfund', 'admin.providentfund.members'),
(672, 'Providentfund Setting', 'Providentfund', 'admin.providentfund.setting'),
(673, 'Providentfund Setting Update', 'Providentfund', 'admin.providentfund.setting.update'),
(674, 'Providentfund Opening', 'Providentfund', 'admin.providentfund.opening'),
(675, 'Providentfund Opening Store', 'Providentfund', 'admin.providentfund.opening.store'),
(676, 'Providentfund Profit', 'Providentfund', 'admin.providentfund.profit'),
(677, 'Providentfund Profit Store', 'Providentfund', 'admin.providentfund.profit.store'),
(678, 'Providentfund Withdrawal', 'Providentfund', 'admin.providentfund.withdrawal'),
(679, 'Providentfund Withdrawal Store', 'Providentfund', 'admin.providentfund.withdrawal.store'),
(680, 'Providentfund Statement', 'Providentfund', 'admin.providentfund.statement'),
(681, 'Providentfund Destroy', 'Providentfund', 'admin.providentfund.destroy'),
(682, 'Reports Cashregister', 'Reports', 'admin.reports.cashregister'),
(683, 'Reports Taxdeduction', 'Reports', 'admin.reports.taxdeduction'),
(684, 'Documentterm Index', 'Documentterm', 'admin.documentterm.index'),
(685, 'Documentterm Store', 'Documentterm', 'admin.documentterm.store'),
(686, 'Documentterm Update', 'Documentterm', 'admin.documentterm.update'),
(687, 'Documentterm Destroy', 'Documentterm', 'admin.documentterm.destroy'),
(688, 'Customersettlement Index', 'Customersettlement', 'admin.customersettlement.index'),
(689, 'Customersettlement Create', 'Customersettlement', 'admin.customersettlement.create'),
(690, 'Customersettlement Store', 'Customersettlement', 'admin.customersettlement.store'),
(691, 'Customersettlement Edit', 'Customersettlement', 'admin.customersettlement.edit'),
(692, 'Customersettlement Update', 'Customersettlement', 'admin.customersettlement.update'),
(693, 'Customersettlement Destroy', 'Customersettlement', 'admin.customersettlement.destroy'),
(694, 'Suppliersettlement Index', 'Suppliersettlement', 'admin.suppliersettlement.index'),
(695, 'Suppliersettlement Create', 'Suppliersettlement', 'admin.suppliersettlement.create'),
(696, 'Suppliersettlement Store', 'Suppliersettlement', 'admin.suppliersettlement.store'),
(697, 'Suppliersettlement Edit', 'Suppliersettlement', 'admin.suppliersettlement.edit'),
(698, 'Suppliersettlement Update', 'Suppliersettlement', 'admin.suppliersettlement.update'),
(699, 'Suppliersettlement Destroy', 'Suppliersettlement', 'admin.suppliersettlement.destroy'),
(700, 'Requisition Pending Return', 'Requisition', 'admin.requisition.pending'),
(701, 'Requisition Sale Report', 'Requisition', 'admin.requisition.report'),
(702, 'Requisition Return', 'Requisition', 'admin.requisition.return'),
(703, 'Requisition Return Save', 'Requisition', 'admin.requisition.return.save'),
(704, 'Requisition Reopen', 'Requisition', 'admin.requisition.reopen'),
(705, 'Customers Ledger', 'Customers', 'admin.customers.ledger'),
(706, 'Reports Sales Collection', 'Reports', 'admin.reports.collection'),
(707, 'Expense Pay', 'Expense', 'admin.expense.pay'),
(708, 'Expense Pay Store', 'Expense', 'admin.expense.pay.store'),
(709, 'Employee Request List', 'Employee Requests', 'admin.employeerequest.index'),
(710, 'Employee Request Review', 'Employee Requests', 'admin.employeerequest.show'),
(711, 'Employee Request Approve', 'Employee Requests', 'admin.employeerequest.approve'),
(712, 'Employee Request Reject', 'Employee Requests', 'admin.employeerequest.reject'),
(713, 'Department List', 'Department', 'admin.department.index'),
(714, 'Department Store', 'Department', 'admin.department.store'),
(715, 'Department Update', 'Department', 'admin.department.update'),
(716, 'Department Destroy', 'Department', 'admin.department.destroy'),
(717, 'Employee Open Portal', 'Employee', 'admin.employee.portal'),
(718, 'Chart of Accounts List', 'Chart of Accounts', 'admin.ledger.index'),
(719, 'Chart of Accounts Store', 'Chart of Accounts', 'admin.ledger.store'),
(720, 'Chart of Accounts Update', 'Chart of Accounts', 'admin.ledger.update'),
(721, 'Chart of Accounts Destroy', 'Chart of Accounts', 'admin.ledger.destroy'),
(722, 'Financial Year List', 'Financial Year', 'admin.financialyear.index'),
(723, 'Financial Year Store', 'Financial Year', 'admin.financialyear.store'),
(724, 'Financial Year Update', 'Financial Year', 'admin.financialyear.update');
INSERT INTO `permissions` (`id`, `name`, `group`, `code`) VALUES
(725, 'Financial Year Destroy', 'Financial Year', 'admin.financialyear.destroy'),
(726, 'Financial Year Close', 'Financial Year', 'admin.financialyear.close'),
(727, 'Financial Year Reopen', 'Financial Year', 'admin.financialyear.reopen'),
(733, 'Journal List', 'Journal', 'admin.journal.index'),
(734, 'Journal Entry View', 'Journal', 'admin.journal.show'),
(735, 'Manual Journal Entry Form', 'Journal', 'admin.journal.create'),
(736, 'Manual Journal Entry Store', 'Journal', 'admin.journal.store'),
(737, 'Journal Entry Reverse', 'Journal', 'admin.journal.reverse'),
(738, 'Trial Balance Report', 'Report', 'admin.reports.trialbalance'),
(739, 'Balance Sheet', 'Report', 'admin.reports.balancesheet'),
(740, 'Income Statement', 'Report', 'admin.reports.incomestatement'),
(741, 'Inventory Valuation Report', 'Fixed Assets', 'admin.reports.inventoryvalue'),
(742, 'Depreciation List', 'Fixed Assets', 'admin.depreciation.index'),
(743, 'Depreciation Run', 'Fixed Assets', 'admin.depreciation.run'),
(744, 'Asset Disposal', 'Fixed Assets', 'admin.depreciation.dispose'),
(745, 'Financial Ratios Report', 'Report', 'admin.reports.ratios'),
(746, 'Provident Fund Statement', 'Provident Fund', 'admin.providentfund.fundstatement'),
(747, 'Provident Fund Forfeiture Form', 'Provident Fund', 'admin.providentfund.forfeitForm'),
(748, 'Provident Fund Forfeiture', 'Provident Fund', 'admin.providentfund.forfeit'),
(749, 'Operating Cost Report', 'Report', 'admin.reports.operatingcost'),
(750, 'Year End Closing', 'Year End', 'admin.yearend.index'),
(751, 'Closing Statement', 'Year End', 'admin.yearend.statement'),
(752, 'Close Financial Year', 'Year End', 'admin.yearend.close'),
(753, 'Reopen Financial Year', 'Year End', 'admin.yearend.reopen'),
(754, 'Asset Depreciation Setup', 'Fixed Assets', 'admin.depreciation.update'),
(755, 'Role Permissions', 'Role', 'admin.permissions.index'),
(756, 'Role Permissions Update', 'Role', 'admin.permissions.update'),
(757, 'Service Payment Receive Form', 'Service', 'admin.serviceinvoicepayment.receive'),
(758, 'Service Bill Review', 'Service', 'admin.serviceinvoice.review'),
(759, 'Cheque Register', 'Accounts', 'admin.cheque.index'),
(760, 'Cheque Details', 'Accounts', 'admin.cheque.show'),
(761, 'Cheque Deposit', 'Accounts', 'admin.cheque.deposit'),
(762, 'Cheque Clear', 'Accounts', 'admin.cheque.clear'),
(763, 'Cheque Bounce', 'Accounts', 'admin.cheque.bounce'),
(764, 'Cheque Cancel', 'Accounts', 'admin.cheque.cancel'),
(765, 'Cheque Reopen', 'Accounts', 'admin.cheque.reopen'),
(766, 'Cheque Reversal Settled', 'Accounts', 'admin.cheque.settled'),
(767, 'Bank Reconciliation', 'Accounts', 'admin.reconciliation.index'),
(768, 'Bank Reconciliation Start', 'Accounts', 'admin.reconciliation.create'),
(769, 'Bank Reconciliation Store', 'Accounts', 'admin.reconciliation.store'),
(770, 'Bank Reconciliation Worksheet', 'Accounts', 'admin.reconciliation.show'),
(771, 'Bank Reconciliation Save', 'Accounts', 'admin.reconciliation.update'),
(772, 'Bank Reconciliation Close', 'Accounts', 'admin.reconciliation.close'),
(773, 'Bank Reconciliation Reopen', 'Accounts', 'admin.reconciliation.reopen'),
(774, 'Bank Reconciliation Delete', 'Accounts', 'admin.reconciliation.destroy'),
(775, 'Audit Log', 'Staff', 'admin.auditlog.index'),
(776, 'Login History', 'Staff', 'admin.auditlog.logins'),
(777, 'Receivable Ageing Report', 'Report', 'admin.reports.receivableageing'),
(778, 'Payable Ageing Report', 'Report', 'admin.reports.payableageing'),
(779, 'Cash Flow Statement', 'Report', 'admin.reports.cashflow'),
(780, 'General Ledger Report', 'Report', 'admin.reports.generalledger'),
(781, 'Customer Ledger Report', 'Report', 'admin.reports.customerledger'),
(782, 'Supplier Ledger Report', 'Report', 'admin.reports.supplierledger'),
(783, 'Email Party Ledger', 'Report', 'admin.reports.ledgeremail'),
(784, 'Email All Ledgers (list)', 'Report', 'admin.reports.ledgerbulk'),
(785, 'Email All Ledgers (send)', 'Report', 'admin.reports.ledgerbulksend'),
(786, 'Provident Fund Contribution Register', 'Provident Fund', 'admin.providentfund.register'),
(787, 'Provident Fund Control Account', 'Provident Fund', 'admin.providentfund.reconciliation'),
(788, 'Website Leads', 'Website Leads', 'admin.websitelead.index'),
(789, 'View Website Lead', 'Website Leads', 'admin.websitelead.show'),
(790, 'Update Website Lead', 'Website Leads', 'admin.websitelead.update'),
(791, 'Delete Website Lead', 'Website Leads', 'admin.websitelead.destroy'),
(792, 'Website Lead Notification Email', 'Website Leads', 'admin.websitelead.settings'),
(793, 'SEO & Tracking', 'SEO & Tracking', 'admin.websiteseo.index'),
(794, 'Update SEO & Tracking', 'SEO & Tracking', 'admin.websiteseo.update'),
(795, 'Visitor Analytics', 'Visitor Analytics', 'admin.websiteanalytics.index'),
(796, 'Clear Cache', 'Settings', 'admin.cache.clear'),
(797, 'Employee CV Download', 'Employees', 'admin.employee.attachment');

-- --------------------------------------------------------

--
-- Table structure for table `permission_role`
--

CREATE TABLE `permission_role` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_role`
--

INSERT INTO `permission_role` (`id`, `permission_id`, `role_id`) VALUES
(1, 1, 1),
(2, 2, 1),
(3, 3, 1),
(4, 4, 1),
(5, 5, 1),
(6, 6, 1),
(7, 7, 1),
(8, 8, 1),
(9, 9, 1),
(10, 10, 1),
(11, 11, 1),
(12, 12, 1),
(13, 13, 1),
(14, 14, 1),
(15, 15, 1),
(22, 22, 1),
(23, 23, 1),
(24, 24, 1),
(25, 25, 1),
(26, 26, 1),
(27, 27, 1),
(28, 28, 1),
(29, 29, 1),
(30, 30, 1),
(31, 31, 1),
(32, 32, 1),
(33, 33, 1),
(34, 34, 1),
(35, 35, 1),
(36, 36, 1),
(37, 37, 1),
(44, 44, 1),
(45, 45, 1),
(46, 46, 1),
(47, 47, 1),
(48, 48, 1),
(49, 49, 1),
(50, 50, 1),
(51, 51, 1),
(52, 52, 1),
(53, 53, 1),
(54, 54, 1),
(55, 55, 1),
(56, 56, 1),
(57, 57, 1),
(58, 58, 1),
(59, 59, 1),
(60, 60, 1),
(61, 61, 1),
(68, 68, 1),
(69, 69, 1),
(70, 70, 1),
(71, 71, 1),
(72, 72, 1),
(73, 73, 1),
(74, 74, 1),
(75, 75, 1),
(76, 76, 1),
(77, 77, 1),
(78, 78, 1),
(79, 79, 1),
(80, 80, 1),
(81, 81, 1),
(82, 82, 1),
(83, 83, 1),
(84, 84, 1),
(85, 85, 1),
(86, 86, 1),
(87, 87, 1),
(88, 88, 1),
(89, 89, 1),
(90, 90, 1),
(91, 91, 1),
(92, 92, 1),
(93, 93, 1),
(94, 94, 1),
(95, 95, 1),
(96, 96, 1),
(97, 97, 1),
(98, 98, 1),
(99, 99, 1),
(100, 100, 1),
(101, 101, 1),
(102, 102, 1),
(103, 103, 1),
(104, 104, 1),
(105, 105, 1),
(106, 106, 1),
(107, 107, 1),
(108, 108, 1),
(109, 109, 1),
(110, 110, 1),
(111, 111, 1),
(112, 112, 1),
(113, 113, 1),
(114, 114, 1),
(115, 115, 1),
(116, 116, 1),
(117, 117, 1),
(118, 118, 1),
(126, 126, 1),
(127, 127, 1),
(128, 128, 1),
(129, 129, 1),
(130, 130, 1),
(131, 131, 1),
(132, 132, 1),
(133, 133, 1),
(134, 134, 1),
(135, 135, 1),
(136, 136, 1),
(137, 137, 1),
(138, 138, 1),
(139, 139, 1),
(140, 140, 1),
(141, 141, 1),
(142, 142, 1),
(143, 143, 1),
(144, 144, 1),
(145, 145, 1),
(146, 146, 1),
(147, 147, 1),
(148, 148, 1),
(149, 149, 1),
(150, 150, 1),
(151, 151, 1),
(152, 152, 1),
(153, 153, 1),
(154, 154, 1),
(155, 155, 1),
(156, 156, 1),
(157, 157, 1),
(158, 158, 1),
(159, 159, 1),
(160, 160, 1),
(161, 161, 1),
(162, 162, 1),
(163, 163, 1),
(164, 164, 1),
(165, 165, 1),
(166, 166, 1),
(167, 167, 1),
(168, 168, 1),
(169, 169, 1),
(170, 170, 1),
(171, 171, 1),
(172, 172, 1),
(173, 173, 1),
(174, 174, 1),
(177, 177, 1),
(182, 182, 1),
(183, 183, 1),
(184, 184, 1),
(185, 185, 1),
(186, 186, 1),
(187, 187, 1),
(188, 188, 1),
(189, 189, 1),
(190, 190, 1),
(191, 191, 1),
(192, 192, 1),
(193, 193, 1),
(194, 194, 1),
(195, 195, 1),
(196, 196, 1),
(197, 197, 1),
(198, 198, 1),
(199, 199, 1),
(200, 200, 1),
(201, 201, 1),
(202, 202, 1),
(203, 203, 1),
(204, 204, 1),
(205, 205, 1),
(206, 206, 1),
(207, 207, 1),
(208, 208, 1),
(209, 209, 1),
(210, 210, 1),
(211, 211, 1),
(212, 212, 1),
(213, 213, 1),
(214, 214, 1),
(215, 215, 1),
(216, 216, 1),
(217, 217, 1),
(218, 218, 1),
(219, 219, 1),
(220, 220, 1),
(221, 221, 1),
(222, 222, 1),
(223, 223, 1),
(231, 231, 1),
(232, 232, 1),
(233, 233, 1),
(234, 234, 1),
(235, 235, 1),
(236, 236, 1),
(237, 237, 1),
(238, 238, 1),
(239, 239, 1),
(240, 240, 1),
(241, 241, 1),
(242, 242, 1),
(243, 243, 1),
(244, 244, 1),
(245, 245, 1),
(246, 246, 1),
(247, 247, 1),
(248, 248, 1),
(249, 249, 1),
(250, 250, 1),
(251, 251, 1),
(252, 252, 1),
(253, 253, 1),
(254, 254, 1),
(255, 255, 1),
(256, 256, 1),
(257, 257, 1),
(258, 258, 1),
(259, 259, 1),
(260, 260, 1),
(261, 261, 1),
(262, 262, 1),
(263, 263, 1),
(264, 264, 1),
(265, 265, 1),
(266, 266, 1),
(267, 267, 1),
(268, 268, 1),
(269, 269, 1),
(270, 270, 1),
(271, 271, 1),
(272, 272, 1),
(273, 273, 1),
(274, 274, 1),
(275, 275, 1),
(276, 276, 1),
(277, 277, 1),
(278, 278, 1),
(279, 279, 1),
(280, 280, 1),
(287, 287, 1),
(288, 288, 1),
(289, 289, 1),
(290, 290, 1),
(291, 291, 1),
(292, 292, 1),
(293, 293, 1),
(294, 294, 1),
(295, 295, 1),
(296, 296, 1),
(297, 297, 1),
(298, 298, 1),
(299, 299, 1),
(300, 300, 1),
(301, 301, 1),
(302, 302, 1),
(303, 303, 1),
(304, 304, 1),
(305, 305, 1),
(306, 306, 1),
(307, 307, 1),
(308, 308, 1),
(309, 309, 1),
(310, 310, 1),
(311, 311, 1),
(312, 312, 1),
(313, 313, 1),
(314, 314, 1),
(315, 315, 1),
(316, 316, 1),
(317, 317, 1),
(318, 318, 1),
(319, 319, 1),
(320, 320, 1),
(321, 321, 1),
(322, 322, 1),
(323, 323, 1),
(324, 324, 1),
(325, 325, 1),
(326, 326, 1),
(327, 327, 1),
(328, 328, 1),
(329, 329, 1),
(330, 330, 1),
(331, 331, 1),
(332, 332, 1),
(333, 333, 1),
(334, 334, 1),
(335, 335, 1),
(336, 336, 1),
(337, 337, 1),
(338, 338, 1),
(339, 339, 1),
(340, 340, 1),
(341, 341, 1),
(342, 342, 1),
(343, 343, 1),
(344, 344, 1),
(345, 345, 1),
(346, 346, 1),
(347, 347, 1),
(348, 348, 1),
(349, 349, 1),
(350, 350, 1),
(351, 351, 1),
(352, 352, 1),
(353, 353, 1),
(354, 354, 1),
(355, 355, 1),
(356, 356, 1),
(357, 357, 1),
(358, 358, 1),
(359, 359, 1),
(360, 360, 1),
(361, 361, 1),
(362, 362, 1),
(363, 363, 1),
(364, 364, 1),
(365, 365, 1),
(366, 366, 1),
(367, 367, 1),
(368, 368, 1),
(369, 369, 1),
(370, 370, 1),
(371, 371, 1),
(372, 372, 1),
(373, 373, 1),
(374, 374, 1),
(375, 375, 1),
(376, 376, 1),
(377, 377, 1),
(378, 378, 1),
(379, 379, 1),
(380, 380, 1),
(381, 381, 1),
(382, 382, 1),
(383, 383, 1),
(384, 384, 1),
(385, 385, 1),
(386, 386, 1),
(387, 387, 1),
(388, 388, 1),
(389, 389, 1),
(390, 390, 1),
(391, 391, 1),
(392, 392, 1),
(393, 393, 1),
(394, 394, 1),
(395, 395, 1),
(396, 396, 1),
(397, 397, 1),
(398, 398, 1),
(399, 399, 1),
(400, 400, 1),
(401, 401, 1),
(402, 402, 1),
(403, 403, 1),
(404, 404, 1),
(405, 405, 1),
(406, 406, 1),
(407, 407, 1),
(408, 408, 1),
(409, 409, 1),
(410, 410, 1),
(411, 411, 1),
(412, 412, 1),
(413, 413, 1),
(414, 414, 1),
(415, 415, 1),
(416, 416, 1),
(417, 417, 1),
(418, 418, 1),
(419, 419, 1),
(420, 420, 1),
(421, 421, 1),
(422, 422, 1),
(423, 423, 1),
(424, 424, 1),
(425, 425, 1),
(426, 426, 1),
(427, 427, 1),
(428, 428, 1),
(429, 429, 1),
(430, 430, 1),
(431, 431, 1),
(432, 432, 1),
(433, 433, 1),
(434, 434, 1),
(435, 435, 1),
(436, 436, 1),
(444, 444, 1),
(445, 445, 1),
(446, 446, 1),
(447, 447, 1),
(448, 448, 1),
(449, 449, 1),
(450, 450, 1),
(451, 451, 1),
(452, 452, 1),
(453, 453, 1),
(454, 454, 1),
(455, 455, 1),
(456, 456, 1),
(457, 457, 1),
(458, 458, 1),
(460, 460, 1),
(461, 461, 1),
(462, 462, 1),
(463, 463, 1),
(464, 464, 1),
(465, 465, 1),
(466, 466, 1),
(467, 467, 1),
(468, 468, 1),
(469, 469, 1),
(470, 470, 1),
(471, 471, 1),
(472, 472, 1),
(473, 473, 1),
(474, 474, 1),
(475, 475, 1),
(476, 476, 1),
(477, 477, 1),
(478, 478, 1),
(479, 479, 1),
(480, 480, 1),
(481, 481, 1),
(482, 482, 1),
(483, 483, 1),
(484, 484, 1),
(485, 485, 1),
(486, 486, 1),
(487, 487, 1),
(488, 488, 1),
(489, 489, 1),
(490, 490, 1),
(491, 491, 1),
(492, 492, 1),
(493, 493, 1),
(494, 494, 1),
(495, 495, 1),
(496, 496, 1),
(497, 497, 1),
(498, 498, 1),
(499, 499, 1),
(500, 500, 1),
(501, 501, 1),
(502, 502, 1),
(503, 503, 1),
(504, 504, 1),
(505, 505, 1),
(506, 506, 1),
(507, 507, 1),
(508, 508, 1),
(509, 509, 1),
(510, 510, 1),
(511, 511, 1),
(512, 512, 1),
(513, 513, 1),
(514, 514, 1),
(515, 515, 1),
(516, 516, 1),
(517, 517, 1),
(518, 518, 1),
(519, 519, 1),
(520, 520, 1),
(521, 521, 1),
(522, 522, 1),
(523, 523, 1),
(524, 524, 1),
(525, 525, 1),
(526, 526, 1),
(527, 527, 1),
(528, 528, 1),
(529, 529, 1),
(530, 530, 1),
(531, 531, 1),
(532, 532, 1),
(533, 533, 1),
(534, 534, 1),
(535, 535, 1),
(536, 536, 1),
(537, 537, 1),
(538, 538, 1),
(539, 539, 1),
(540, 540, 1),
(541, 541, 1),
(542, 542, 1),
(543, 543, 1),
(544, 544, 1),
(545, 545, 1),
(546, 546, 1),
(547, 547, 1),
(548, 548, 1),
(549, 549, 1),
(550, 550, 1),
(551, 551, 1),
(552, 552, 1),
(553, 553, 1),
(554, 554, 1),
(555, 555, 1),
(556, 556, 1),
(557, 557, 1),
(558, 558, 1),
(559, 559, 1),
(560, 560, 1),
(561, 561, 1),
(562, 562, 1),
(563, 563, 1),
(564, 564, 1),
(565, 565, 1),
(566, 566, 1),
(567, 567, 1),
(568, 568, 1),
(569, 569, 1),
(570, 570, 1),
(571, 571, 1),
(572, 572, 1),
(573, 573, 1),
(574, 574, 1),
(575, 575, 1),
(576, 576, 1),
(577, 577, 1),
(578, 578, 1),
(579, 579, 1),
(580, 580, 1),
(581, 581, 1),
(582, 582, 1),
(583, 583, 1),
(584, 584, 1),
(585, 585, 1),
(586, 586, 1),
(587, 587, 1),
(588, 588, 1),
(589, 589, 1),
(590, 590, 1),
(591, 591, 1),
(592, 592, 1),
(593, 593, 1),
(594, 594, 1),
(595, 595, 1),
(596, 596, 1),
(597, 597, 1),
(598, 598, 1),
(599, 599, 1),
(600, 600, 1),
(601, 601, 1),
(602, 602, 1),
(603, 603, 1),
(604, 604, 1),
(605, 605, 1),
(606, 606, 1),
(607, 607, 1),
(608, 608, 1),
(609, 609, 1),
(610, 610, 1),
(611, 611, 1),
(612, 612, 1),
(613, 613, 1),
(1227, 614, 1),
(1228, 615, 1),
(1229, 616, 1),
(1230, 617, 1),
(1231, 618, 1),
(1232, 619, 1),
(1233, 620, 1),
(1234, 621, 1),
(1247, 622, 1),
(1248, 623, 1),
(1249, 624, 1),
(1250, 625, 1),
(1251, 626, 1),
(1252, 627, 1),
(1253, 628, 1),
(1254, 629, 1),
(1255, 630, 1),
(1256, 631, 1),
(1257, 632, 1),
(1258, 633, 1),
(1259, 634, 1),
(1260, 635, 1),
(1261, 636, 1),
(1262, 637, 1),
(1263, 638, 1),
(1264, 639, 1),
(1265, 640, 1),
(1285, 641, 1),
(1286, 642, 1),
(1287, 643, 1),
(1288, 644, 1),
(1289, 645, 1),
(1290, 646, 1),
(1291, 647, 1),
(1292, 648, 1),
(1293, 649, 1),
(1294, 650, 1),
(1295, 651, 1),
(1296, 652, 1),
(1297, 653, 1),
(1298, 654, 1),
(1299, 655, 1),
(1300, 656, 1),
(1301, 657, 1),
(1302, 658, 1),
(1303, 659, 1),
(1304, 660, 1),
(1305, 661, 1),
(1306, 662, 1),
(1307, 663, 1),
(1308, 664, 1),
(1309, 665, 1),
(1310, 666, 1),
(1311, 667, 1),
(1312, 668, 1),
(1313, 669, 1),
(1343, 670, 1),
(1344, 671, 1),
(1345, 672, 1),
(1346, 673, 1),
(1347, 674, 1),
(1348, 675, 1),
(1349, 676, 1),
(1350, 677, 1),
(1351, 678, 1),
(1352, 679, 1),
(1353, 680, 1),
(1354, 681, 1),
(1368, 682, 1),
(1370, 683, 1),
(1372, 684, 1),
(1374, 685, 1),
(1376, 686, 1),
(1378, 687, 1),
(1380, 688, 1),
(1382, 689, 1),
(1384, 690, 1),
(1386, 691, 1),
(1388, 692, 1),
(1390, 693, 1),
(1392, 694, 1),
(1394, 695, 1),
(1396, 696, 1),
(1398, 697, 1),
(1400, 698, 1),
(1402, 699, 1),
(1404, 700, 1),
(1406, 701, 1),
(1408, 702, 1),
(1410, 703, 1),
(1412, 704, 1),
(1414, 705, 1),
(1416, 706, 1),
(1418, 707, 1),
(1420, 708, 1),
(1427, 709, 1),
(1429, 710, 1),
(1431, 711, 1),
(1433, 712, 1),
(1436, 713, 1),
(1438, 714, 1),
(1440, 715, 1),
(1442, 716, 1),
(1444, 717, 1),
(1447, 718, 1),
(1449, 719, 1),
(1451, 720, 1),
(1453, 721, 1),
(1456, 722, 1),
(1458, 723, 1),
(1460, 724, 1),
(1462, 725, 1),
(1464, 726, 1),
(1466, 727, 1),
(1479, 733, 1),
(1481, 734, 1),
(1483, 735, 1),
(1484, 736, 1),
(1485, 737, 1),
(1492, 738, 1),
(1495, 739, 1),
(1497, 740, 1),
(1500, 741, 1),
(1502, 742, 1),
(1504, 743, 1),
(1506, 744, 1),
(1509, 745, 1),
(1512, 746, 1),
(1514, 747, 1),
(1516, 748, 1),
(1519, 749, 1),
(1522, 750, 1),
(1524, 751, 1),
(1526, 752, 1),
(1527, 753, 1),
(1529, 754, 1),
(1533, 755, 1),
(1534, 756, 1),
(1538, 757, 1),
(1540, 758, 1),
(1542, 759, 1),
(1544, 760, 1),
(1546, 761, 1),
(1548, 762, 1),
(1550, 763, 1),
(1552, 764, 1),
(1554, 765, 1),
(1556, 766, 1),
(1560, 767, 1),
(1562, 768, 1),
(1564, 769, 1),
(1566, 770, 1),
(1568, 771, 1),
(1570, 772, 1),
(1572, 773, 1),
(1574, 774, 1),
(3315, 775, 1),
(3316, 776, 1),
(3443, 777, 1),
(3445, 778, 1),
(3573, 779, 1),
(3575, 780, 1),
(3703, 781, 1),
(3705, 782, 1),
(3833, 783, 1),
(3961, 784, 1),
(3962, 785, 1),
(4603, 786, 1),
(4605, 787, 1),
(4735, 788, 1),
(4737, 789, 1),
(4739, 790, 1),
(4741, 791, 1),
(4742, 792, 1),
(5003, 793, 1),
(5005, 794, 1),
(5268, 795, 1),
(8319, 796, 1),
(8320, 797, 1),
(614, 1, 3),
(615, 2, 3),
(616, 3, 3),
(617, 4, 3),
(618, 5, 3),
(619, 6, 3),
(620, 7, 3),
(621, 8, 3),
(622, 9, 3),
(623, 10, 3),
(624, 11, 3),
(625, 12, 3),
(626, 13, 3),
(627, 14, 3),
(628, 15, 3),
(635, 22, 3),
(636, 23, 3),
(637, 24, 3),
(638, 25, 3),
(639, 26, 3),
(640, 27, 3),
(641, 28, 3),
(642, 29, 3),
(643, 30, 3),
(644, 31, 3),
(645, 32, 3),
(646, 33, 3),
(647, 34, 3),
(648, 35, 3),
(649, 36, 3),
(650, 37, 3),
(657, 44, 3),
(658, 45, 3),
(659, 46, 3),
(660, 47, 3),
(661, 48, 3),
(662, 49, 3),
(663, 50, 3),
(665, 52, 3),
(666, 53, 3),
(667, 54, 3),
(668, 55, 3),
(669, 56, 3),
(670, 57, 3),
(671, 58, 3),
(672, 59, 3),
(673, 60, 3),
(674, 61, 3),
(682, 69, 3),
(683, 70, 3),
(684, 71, 3),
(685, 72, 3),
(686, 73, 3),
(687, 74, 3),
(689, 76, 3),
(690, 77, 3),
(691, 78, 3),
(692, 79, 3),
(693, 80, 3),
(694, 81, 3),
(696, 83, 3),
(697, 84, 3),
(698, 85, 3),
(699, 86, 3),
(700, 87, 3),
(701, 88, 3),
(703, 90, 3),
(704, 91, 3),
(705, 92, 3),
(706, 93, 3),
(707, 94, 3),
(708, 95, 3),
(710, 97, 3),
(711, 98, 3),
(712, 99, 3),
(713, 100, 3),
(714, 101, 3),
(715, 102, 3),
(716, 103, 3),
(717, 104, 3),
(718, 105, 3),
(719, 106, 3),
(720, 107, 3),
(721, 108, 3),
(722, 109, 3),
(723, 110, 3),
(725, 112, 3),
(726, 113, 3),
(727, 114, 3),
(728, 115, 3),
(729, 116, 3),
(730, 117, 3),
(739, 126, 3),
(740, 127, 3),
(741, 128, 3),
(742, 129, 3),
(743, 130, 3),
(744, 131, 3),
(746, 133, 3),
(747, 134, 3),
(748, 135, 3),
(749, 136, 3),
(750, 137, 3),
(751, 138, 3),
(753, 140, 3),
(754, 141, 3),
(755, 142, 3),
(756, 143, 3),
(757, 144, 3),
(758, 145, 3),
(759, 146, 3),
(760, 147, 3),
(761, 148, 3),
(762, 149, 3),
(763, 150, 3),
(764, 151, 3),
(765, 152, 3),
(767, 154, 3),
(768, 155, 3),
(769, 156, 3),
(770, 157, 3),
(771, 158, 3),
(772, 159, 3),
(773, 160, 3),
(774, 161, 3),
(775, 162, 3),
(776, 163, 3),
(777, 164, 3),
(778, 165, 3),
(779, 166, 3),
(781, 168, 3),
(782, 169, 3),
(783, 170, 3),
(784, 171, 3),
(785, 172, 3),
(786, 173, 3),
(790, 177, 3),
(795, 182, 3),
(796, 183, 3),
(797, 184, 3),
(798, 185, 3),
(799, 186, 3),
(800, 187, 3),
(802, 189, 3),
(803, 190, 3),
(804, 191, 3),
(805, 192, 3),
(806, 193, 3),
(807, 194, 3),
(809, 196, 3),
(810, 197, 3),
(811, 198, 3),
(812, 199, 3),
(813, 200, 3),
(814, 201, 3),
(816, 203, 3),
(817, 204, 3),
(818, 205, 3),
(819, 206, 3),
(820, 207, 3),
(821, 208, 3),
(823, 210, 3),
(824, 211, 3),
(825, 212, 3),
(826, 213, 3),
(827, 214, 3),
(828, 215, 3),
(829, 216, 3),
(830, 217, 3),
(831, 218, 3),
(832, 219, 3),
(833, 220, 3),
(834, 221, 3),
(835, 222, 3),
(844, 231, 3),
(845, 232, 3),
(846, 233, 3),
(847, 234, 3),
(848, 235, 3),
(849, 236, 3),
(851, 238, 3),
(852, 239, 3),
(853, 240, 3),
(854, 241, 3),
(855, 242, 3),
(856, 243, 3),
(857, 244, 3),
(858, 245, 3),
(859, 246, 3),
(860, 247, 3),
(861, 248, 3),
(862, 249, 3),
(863, 250, 3),
(865, 252, 3),
(866, 253, 3),
(867, 254, 3),
(868, 255, 3),
(869, 256, 3),
(870, 257, 3),
(872, 259, 3),
(873, 260, 3),
(874, 261, 3),
(875, 262, 3),
(876, 263, 3),
(877, 264, 3),
(879, 266, 3),
(880, 267, 3),
(881, 268, 3),
(882, 269, 3),
(883, 270, 3),
(884, 271, 3),
(886, 273, 3),
(887, 274, 3),
(888, 275, 3),
(889, 276, 3),
(890, 277, 3),
(891, 278, 3),
(893, 280, 3),
(900, 287, 3),
(901, 288, 3),
(902, 289, 3),
(903, 290, 3),
(904, 291, 3),
(905, 292, 3),
(907, 294, 3),
(908, 295, 3),
(909, 296, 3),
(910, 297, 3),
(911, 298, 3),
(912, 299, 3),
(914, 301, 3),
(915, 302, 3),
(916, 303, 3),
(917, 304, 3),
(918, 305, 3),
(919, 306, 3),
(921, 308, 3),
(922, 309, 3),
(923, 310, 3),
(924, 311, 3),
(925, 312, 3),
(926, 313, 3),
(928, 315, 3),
(929, 316, 3),
(930, 317, 3),
(931, 318, 3),
(932, 319, 3),
(933, 320, 3),
(935, 322, 3),
(936, 323, 3),
(937, 324, 3),
(938, 325, 3),
(939, 326, 3),
(940, 327, 3),
(942, 329, 3),
(943, 330, 3),
(944, 331, 3),
(945, 332, 3),
(946, 333, 3),
(947, 334, 3),
(948, 335, 3),
(950, 337, 3),
(951, 338, 3),
(952, 339, 3),
(953, 340, 3),
(954, 341, 3),
(955, 342, 3),
(957, 344, 3),
(958, 345, 3),
(959, 346, 3),
(960, 347, 3),
(961, 348, 3),
(962, 349, 3),
(964, 351, 3),
(965, 352, 3),
(966, 353, 3),
(967, 354, 3),
(968, 355, 3),
(969, 356, 3),
(971, 358, 3),
(972, 359, 3),
(973, 360, 3),
(974, 361, 3),
(975, 362, 3),
(976, 363, 3),
(978, 365, 3),
(979, 366, 3),
(980, 367, 3),
(981, 368, 3),
(982, 369, 3),
(983, 370, 3),
(985, 372, 3),
(986, 373, 3),
(987, 374, 3),
(988, 375, 3),
(989, 376, 3),
(990, 377, 3),
(992, 379, 3),
(993, 380, 3),
(994, 381, 3),
(995, 382, 3),
(996, 383, 3),
(997, 384, 3),
(998, 385, 3),
(1000, 387, 3),
(1001, 388, 3),
(1002, 389, 3),
(1003, 390, 3),
(1004, 391, 3),
(1005, 392, 3),
(1006, 393, 3),
(1007, 394, 3),
(1008, 395, 3),
(1009, 396, 3),
(1010, 397, 3),
(1011, 398, 3),
(1012, 399, 3),
(1013, 400, 3),
(1014, 401, 3),
(1015, 402, 3),
(1016, 403, 3),
(1017, 404, 3),
(1018, 405, 3),
(1019, 406, 3),
(1021, 408, 3),
(1022, 409, 3),
(1023, 410, 3),
(1024, 411, 3),
(1025, 412, 3),
(1026, 413, 3),
(1027, 414, 3),
(1029, 416, 3),
(1030, 417, 3),
(1031, 418, 3),
(1032, 419, 3),
(1033, 420, 3),
(1034, 421, 3),
(1036, 423, 3),
(1037, 424, 3),
(1038, 425, 3),
(1039, 426, 3),
(1040, 427, 3),
(1041, 428, 3),
(1043, 430, 3),
(1044, 431, 3),
(1045, 432, 3),
(1046, 433, 3),
(1047, 434, 3),
(1048, 435, 3),
(1049, 436, 3),
(1057, 444, 3),
(1058, 445, 3),
(1059, 446, 3),
(1060, 447, 3),
(1061, 448, 3),
(1062, 449, 3),
(1063, 450, 3),
(1064, 451, 3),
(1065, 452, 3),
(1066, 453, 3),
(1067, 454, 3),
(1068, 455, 3),
(1069, 456, 3),
(1071, 458, 3),
(1073, 460, 3),
(1076, 463, 3),
(1077, 464, 3),
(1078, 465, 3),
(1087, 474, 3),
(1088, 475, 3),
(1089, 476, 3),
(1090, 477, 3),
(1091, 478, 3),
(1092, 479, 3),
(1093, 480, 3),
(1094, 481, 3),
(1095, 482, 3),
(1096, 483, 3),
(1097, 484, 3),
(1098, 485, 3),
(1099, 486, 3),
(1100, 487, 3),
(1101, 488, 3),
(1102, 489, 3),
(1103, 490, 3),
(1104, 491, 3),
(1105, 492, 3),
(1106, 493, 3),
(1107, 494, 3),
(1108, 495, 3),
(1110, 497, 3),
(1111, 498, 3),
(1112, 499, 3),
(1113, 500, 3),
(1114, 501, 3),
(1115, 502, 3),
(1116, 503, 3),
(1117, 504, 3),
(1118, 505, 3),
(1119, 506, 3),
(1120, 507, 3),
(1121, 508, 3),
(1122, 509, 3),
(1123, 510, 3),
(1124, 511, 3),
(1125, 512, 3),
(1126, 513, 3),
(1127, 514, 3),
(1128, 515, 3),
(1129, 516, 3),
(1130, 517, 3),
(1131, 518, 3),
(1132, 519, 3),
(1133, 520, 3),
(1153, 540, 3),
(1154, 541, 3),
(1155, 542, 3),
(1156, 543, 3),
(1157, 544, 3),
(1158, 545, 3),
(1159, 546, 3),
(1160, 547, 3),
(1161, 548, 3),
(1162, 549, 3),
(1163, 550, 3),
(1164, 551, 3),
(1165, 552, 3),
(1166, 553, 3),
(1167, 554, 3),
(1168, 555, 3),
(1169, 556, 3),
(1170, 557, 3),
(1171, 558, 3),
(1183, 570, 3),
(1184, 571, 3),
(1185, 572, 3),
(1186, 573, 3),
(1187, 574, 3),
(1188, 575, 3),
(1189, 576, 3),
(1190, 577, 3),
(1191, 578, 3),
(1192, 579, 3),
(1193, 580, 3),
(1194, 581, 3),
(1195, 582, 3),
(1196, 583, 3),
(1197, 584, 3),
(1198, 585, 3),
(1199, 586, 3),
(1200, 587, 3),
(1201, 588, 3),
(1202, 589, 3),
(1203, 590, 3),
(1204, 591, 3),
(1205, 592, 3),
(1206, 593, 3),
(1207, 594, 3),
(1208, 595, 3),
(1209, 596, 3),
(1210, 597, 3),
(1212, 599, 3),
(1213, 600, 3),
(1214, 601, 3),
(1215, 602, 3),
(1216, 603, 3),
(1217, 604, 3),
(1235, 614, 3),
(1236, 615, 3),
(1237, 616, 3),
(1238, 617, 3),
(1239, 618, 3),
(1240, 619, 3),
(1241, 620, 3),
(1242, 621, 3),
(1266, 622, 3),
(1267, 623, 3),
(1268, 624, 3),
(1269, 625, 3),
(1270, 626, 3),
(1271, 627, 3),
(1273, 629, 3),
(1274, 630, 3),
(1275, 631, 3),
(1276, 632, 3),
(1278, 634, 3),
(1279, 635, 3),
(1280, 636, 3),
(1281, 637, 3),
(1282, 638, 3),
(1284, 640, 3),
(1314, 641, 3),
(1315, 642, 3),
(1316, 643, 3),
(1317, 644, 3),
(1318, 645, 3),
(1319, 646, 3),
(1321, 648, 3),
(1322, 649, 3),
(1323, 650, 3),
(1324, 651, 3),
(1325, 652, 3),
(1326, 653, 3),
(1328, 655, 3),
(1329, 656, 3),
(1330, 657, 3),
(1331, 658, 3),
(1332, 659, 3),
(1333, 660, 3),
(1335, 662, 3),
(1336, 663, 3),
(1337, 664, 3),
(1338, 665, 3),
(1340, 667, 3),
(1341, 668, 3),
(1342, 669, 3),
(1355, 670, 3),
(1356, 671, 3),
(1357, 672, 3),
(1358, 673, 3),
(1359, 674, 3),
(1360, 675, 3),
(1361, 676, 3),
(1362, 677, 3),
(1363, 678, 3),
(1364, 679, 3),
(1365, 680, 3),
(1369, 682, 3),
(1371, 683, 3),
(1373, 684, 3),
(1375, 685, 3),
(1377, 686, 3),
(1379, 687, 3),
(1381, 688, 3),
(1383, 689, 3),
(1385, 690, 3),
(1387, 691, 3),
(1389, 692, 3),
(1393, 694, 3),
(1395, 695, 3),
(1397, 696, 3),
(1399, 697, 3),
(1401, 698, 3),
(1405, 700, 3),
(1407, 701, 3),
(1409, 702, 3),
(1411, 703, 3),
(1413, 704, 3),
(1415, 705, 3),
(1417, 706, 3),
(1419, 707, 3),
(1421, 708, 3),
(1428, 709, 3),
(1430, 710, 3),
(1432, 711, 3),
(1434, 712, 3),
(1437, 713, 3),
(1439, 714, 3),
(1441, 715, 3),
(1443, 716, 3),
(1445, 717, 3),
(1448, 718, 3),
(1457, 722, 3),
(1480, 733, 3),
(1482, 734, 3),
(1493, 738, 3),
(1496, 739, 3),
(1498, 740, 3),
(1501, 741, 3),
(1503, 742, 3),
(1505, 743, 3),
(1507, 744, 3),
(1510, 745, 3),
(1513, 746, 3),
(1515, 747, 3),
(1517, 748, 3),
(1520, 749, 3),
(1523, 750, 3),
(1525, 751, 3),
(1530, 754, 3),
(1539, 757, 3),
(1541, 758, 3),
(1543, 759, 3),
(1545, 760, 3),
(1547, 761, 3),
(1549, 762, 3),
(1551, 763, 3),
(1557, 766, 3),
(1561, 767, 3),
(1563, 768, 3),
(1565, 769, 3),
(1567, 770, 3),
(1569, 771, 3),
(1571, 772, 3),
(3444, 777, 3),
(3446, 778, 3),
(3574, 779, 3),
(3576, 780, 3),
(3704, 781, 3),
(3706, 782, 3),
(3834, 783, 3),
(4604, 786, 3),
(4606, 787, 3),
(4736, 788, 3),
(4738, 789, 3),
(4740, 790, 3),
(5004, 793, 3),
(5269, 795, 3),
(8321, 797, 3);

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_category_id` int(10) UNSIGNED NOT NULL,
  `product_brand_id` bigint(20) DEFAULT NULL,
  `country_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `code` varchar(255) DEFAULT NULL,
  `purchase_price` decimal(20,2) DEFAULT NULL,
  `sale_price` decimal(20,2) DEFAULT NULL,
  `qty` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--




-- --------------------------------------------------------

--
-- Table structure for table `product_brands`
--

CREATE TABLE `product_brands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_brands`
--



-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_categories`
--



-- --------------------------------------------------------

--
-- Table structure for table `product_damages`
--

CREATE TABLE `product_damages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `qty` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unit_cost` decimal(20,4) DEFAULT NULL,
  `inventory_cost` decimal(20,4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_stocks`
--

CREATE TABLE `product_stocks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `stock_id` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `type` enum('purchase','settlement','sales','Opening') NOT NULL DEFAULT 'purchase',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Plus','Minus') NOT NULL DEFAULT 'Plus',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `purchase_detail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `unit_cost` decimal(20,4) DEFAULT NULL,
  `inventory_cost` decimal(20,4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_stocks`
--



-- --------------------------------------------------------

--
-- Table structure for table `provident_fund_transactions`
--

CREATE TABLE `provident_fund_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `month_id` bigint(20) UNSIGNED DEFAULT NULL,
  `year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` enum('opening','employee','employer','profit','withdrawal') NOT NULL,
  `share` enum('employee','employer') NOT NULL DEFAULT 'employee',
  `salary_generate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(15,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_details`
--

CREATE TABLE `purchase_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `price` decimal(20,4) DEFAULT NULL,
  `qty` double DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `paymentstatus` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `purchase_returns`
--

CREATE TABLE `purchase_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_status` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `discount_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ait_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `transport_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `inventory_cost` decimal(20,4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_returns`
--



-- --------------------------------------------------------

--
-- Table structure for table `purchase_return_details`
--

CREATE TABLE `purchase_return_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_return_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_detail_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `price` decimal(20,2) DEFAULT NULL,
  `qty` double DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_return_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `purchase_return_payments`
--

CREATE TABLE `purchase_return_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_return_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchses`
--

CREATE TABLE `purchses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pid` varchar(255) DEFAULT NULL,
  `reference_invoice_no` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `media` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `sub_total` decimal(20,2) DEFAULT NULL,
  `discount` decimal(20,2) DEFAULT NULL,
  `ait` decimal(20,2) DEFAULT NULL,
  `vat` decimal(20,2) DEFAULT NULL,
  `transport_cost` decimal(20,2) DEFAULT NULL,
  `totalamount` decimal(20,2) DEFAULT NULL,
  `paid_amount` decimal(20,2) DEFAULT NULL,
  `previous_due` decimal(20,2) DEFAULT NULL,
  `order_due` decimal(20,2) DEFAULT NULL,
  `supplier_due` decimal(20,2) DEFAULT NULL,
  `payment_status` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `return_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `due_adjusted` decimal(20,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `terms` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchses`
--



-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `qid` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `sub_total` decimal(20,2) DEFAULT NULL,
  `discount_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `discount` decimal(20,2) DEFAULT NULL,
  `discount_amount` decimal(20,2) DEFAULT NULL,
  `ait_type` enum('Fixed','Percentage') DEFAULT NULL,
  `ait` decimal(20,2) DEFAULT NULL,
  `ait_amount` decimal(20,2) DEFAULT NULL,
  `vat_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `vat` decimal(20,2) DEFAULT NULL,
  `vat_amount` decimal(20,2) DEFAULT NULL,
  `totalamount` decimal(20,2) DEFAULT NULL,
  `media` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'submitting employee, null when an admin created it',
  `terms` text DEFAULT NULL,
  `previous_due` decimal(20,2) DEFAULT NULL,
  `total_due` decimal(20,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotations`
--



-- --------------------------------------------------------

--
-- Table structure for table `quotation_details`
--

CREATE TABLE `quotation_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quotation_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `qty` varchar(50) DEFAULT NULL,
  `purchase_price` decimal(20,2) DEFAULT NULL,
  `price` decimal(20,2) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(10) UNSIGNED NOT NULL,
  `edit_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotation_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `requisitions`
--

CREATE TABLE `requisitions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ruid` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL,
  `total_qty` double DEFAULT NULL,
  `media` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `entry_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_id` int(10) UNSIGNED DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `terms` text DEFAULT NULL,
  `note` text DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_id` int(10) UNSIGNED DEFAULT NULL,
  `return_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `requisitions`
--



-- --------------------------------------------------------

--
-- Table structure for table `requisition_details`
--

CREATE TABLE `requisition_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `requisition_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `qty` double DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `note` text DEFAULT NULL,
  `sold_qty` double DEFAULT NULL,
  `returned_qty` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `requisition_details`
--



-- --------------------------------------------------------

--
-- Table structure for table `return_cash_advances`
--

CREATE TABLE `return_cash_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `cash_advance_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Inactive','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'Admin', '2023-05-25 07:53:42', '2023-05-25 07:53:42'),
(3, 'Staff', '2023-07-20 07:07:33', '2024-03-01 21:38:44');

-- --------------------------------------------------------

--
-- Table structure for table `salary_advances`
--

CREATE TABLE `salary_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL,
  `year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `month_id` int(11) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` int(10) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Cancel','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `admin_note` varchar(500) DEFAULT NULL,
  `approved_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `salary_advances`
--



-- --------------------------------------------------------

--
-- Table structure for table `salary_bonus_setups`
--

CREATE TABLE `salary_bonus_setups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `month_id` int(11) DEFAULT NULL,
  `year_id` int(10) UNSIGNED DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salary_deductions`
--

CREATE TABLE `salary_deductions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `month_id` int(10) UNSIGNED NOT NULL,
  `year_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salary_generates`
--

CREATE TABLE `salary_generates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `month_id` int(11) DEFAULT NULL,
  `year_id` int(10) UNSIGNED NOT NULL,
  `salary_amount` decimal(20,2) DEFAULT NULL,
  `advance_salary_amount` decimal(20,2) DEFAULT NULL,
  `bonus_amount` decimal(20,2) DEFAULT NULL,
  `arrear_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `overtime_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `loan_amount` decimal(20,2) DEFAULT NULL,
  `loan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fine_amount` decimal(20,2) DEFAULT NULL,
  `pf_amount` decimal(20,2) DEFAULT NULL,
  `payable_amount` decimal(20,2) DEFAULT NULL,
  `tetra_pf_amount` decimal(20,2) DEFAULT NULL,
  `previous_pf_amount` decimal(20,2) DEFAULT NULL,
  `total_pf_amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `approved_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Generated','Paid','Canceled','Deleted') NOT NULL DEFAULT 'Generated',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `live` tinyint(1) GENERATED ALWAYS AS (if(`deleted_at` is null,1,NULL)) VIRTUAL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salary_increments`
--

CREATE TABLE `salary_increments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `effective_month_id` bigint(20) UNSIGNED DEFAULT NULL,
  `effective_year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `previous_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `increment_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `increment_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `new_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `edit_at` datetime DEFAULT NULL,
  `deleted_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salary_payment_histories`
--

CREATE TABLE `salary_payment_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `salary_generate_id` int(11) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Partial','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salary_setups`
--

CREATE TABLE `salary_setups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `salary_type_id` int(11) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salary_types`
--

CREATE TABLE `salary_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_invoices`
--

CREATE TABLE `service_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `month_id` int(10) UNSIGNED DEFAULT NULL,
  `year_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `type` enum('One Call','Monthy','Yearly') DEFAULT 'One Call',
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Generated','Paid','Partial','Deleted') NOT NULL DEFAULT 'Generated',
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'submitting employee, null when an admin created it',
  `approved_id` int(10) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `discount_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `discount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ait_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `ait` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ait_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_type` enum('Fixed','Percentage') NOT NULL DEFAULT 'Fixed',
  `vat` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `sub_total` decimal(20,2) NOT NULL DEFAULT 0.00,
  `totalamount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `less_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `service_due` decimal(20,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('Unpaid','Partial','Paid') NOT NULL DEFAULT 'Unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_invoices`
--



-- --------------------------------------------------------

--
-- Table structure for table `service_invoice_payments`
--

CREATE TABLE `service_invoice_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(50) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `service_invoice_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Unpaid','Paid','Inactive','Deleted') NOT NULL DEFAULT 'Unpaid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `less_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_deducted_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ait_deducted_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `other_less_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `vat_challan_no` varchar(60) DEFAULT NULL,
  `ait_challan_no` varchar(60) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_invoice_payments`
--



-- --------------------------------------------------------

--
-- Table structure for table `settlements`
--

CREATE TABLE `settlements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `user_type` enum('Customer','Supplier') NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `type` enum('Plus','Minus') NOT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sms_configs`
--

CREATE TABLE `sms_configs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `url` text DEFAULT NULL,
  `appkey` varchar(200) DEFAULT NULL,
  `senderid` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('Daft','Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sms_configs`
--



-- --------------------------------------------------------

--
-- Table structure for table `sms_histories`
--

CREATE TABLE `sms_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sms_config_id` int(10) UNSIGNED NOT NULL,
  `mobile` text NOT NULL,
  `message` text NOT NULL,
  `status` enum('Daft','Pending','Delivered','Failed') NOT NULL DEFAULT 'Delivered',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stocks`
--

CREATE TABLE `stocks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscribers`
--

CREATE TABLE `subscribers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscribers`
--



-- --------------------------------------------------------

--
-- Table structure for table `supplier_advances`
--

CREATE TABLE `supplier_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `used_amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supplier_advances`
--



-- --------------------------------------------------------

--
-- Table structure for table `supplier_due_payments`
--

CREATE TABLE `supplier_due_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Paid','Unpaid','Deleted') NOT NULL DEFAULT 'Paid',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_attachments`
--

CREATE TABLE `support_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_message_id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_messages`
--

CREATE TABLE `support_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `admin_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `message` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT 0,
  `name` varchar(40) DEFAULT NULL,
  `email` varchar(40) DEFAULT NULL,
  `ticket` varchar(40) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0: Open, 1: Answered, 2: Replied, 3: Closed',
  `last_reply` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tax_deductions`
--

CREATE TABLE `tax_deductions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `direction` enum('sales','purchase','service') NOT NULL,
  `tax_type` enum('VAT','AIT') NOT NULL,
  `payment_table` varchar(40) NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `document_id` bigint(20) UNSIGNED DEFAULT NULL,
  `party_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `challan_no` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Pending','Settled','Inactive','Deleted') NOT NULL DEFAULT 'Settled',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tax_deductions`
--



-- --------------------------------------------------------

--
-- Table structure for table `transaction_histories`
--

CREATE TABLE `transaction_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `txt_no` varchar(20) DEFAULT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `reference_no` varchar(255) DEFAULT NULL,
  `module_id` int(11) DEFAULT NULL,
  `module_invoice_id` int(11) DEFAULT NULL,
  `advance_amount` decimal(20,2) DEFAULT NULL,
  `main_amount` decimal(20,2) DEFAULT NULL,
  `amount` decimal(20,2) DEFAULT NULL,
  `pre_balance` decimal(20,2) DEFAULT NULL,
  `per_balance` decimal(20,2) DEFAULT NULL,
  `cdf_type` enum('credit','debit','NoDebitCredit') NOT NULL DEFAULT 'credit',
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reconciliation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reconciled_at` timestamp NULL DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Settled','Unsettled','Deleted') NOT NULL DEFAULT 'Settled',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_histories`
--



-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `short_company_name` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `type` enum('customer','supplier') NOT NULL DEFAULT 'customer',
  `subscribe` enum('Yes','No') DEFAULT 'No',
  `term` enum('Monthly','Yearly','NA') DEFAULT 'NA',
  `amount` decimal(20,2) DEFAULT NULL,
  `service_vat` decimal(8,2) NOT NULL DEFAULT 0.00,
  `service_ait` decimal(8,2) NOT NULL DEFAULT 0.00,
  `opening` decimal(20,2) DEFAULT NULL,
  `opening_due` decimal(20,2) DEFAULT 0.00,
  `opening_due_status` enum('Paid','Unpaid') NOT NULL DEFAULT 'Unpaid',
  `image` varchar(255) DEFAULT NULL,
  `mobile` varchar(40) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0: banned, 1: active',
  `ban_reason` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `theme_color` varchar(16) DEFAULT NULL,
  `theme_mode` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--




-- --------------------------------------------------------

--
-- Table structure for table `user_infos`
--

CREATE TABLE `user_infos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nid` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `passport_no` varchar(255) DEFAULT NULL,
  `passport_file` varchar(255) DEFAULT NULL,
  `passport_expired_date` varchar(255) DEFAULT NULL,
  `own_whatsapp` varchar(255) DEFAULT NULL,
  `bd_whatsapp` varchar(255) DEFAULT NULL,
  `facebook` text DEFAULT NULL,
  `twitter` text DEFAULT NULL,
  `linkedin` text DEFAULT NULL,
  `manager_name` varchar(255) DEFAULT NULL,
  `manager_mobile` varchar(255) DEFAULT NULL,
  `manager_whatsapp` varchar(255) DEFAULT NULL,
  `manager_email` varchar(255) DEFAULT NULL,
  `manager_address` varchar(255) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_logins`
--

CREATE TABLE `user_logins` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `user_ip` varchar(40) DEFAULT NULL,
  `city` varchar(40) DEFAULT NULL,
  `country` varchar(40) DEFAULT NULL,
  `country_code` varchar(40) DEFAULT NULL,
  `longitude` varchar(40) DEFAULT NULL,
  `latitude` varchar(40) DEFAULT NULL,
  `browser` varchar(40) DEFAULT NULL,
  `os` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `warehouses`
--

CREATE TABLE `warehouses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_person_name` varchar(255) DEFAULT NULL,
  `contact_person_email` varchar(255) DEFAULT NULL,
  `contact_person_mobile` varchar(20) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `warehouses`
--

INSERT INTO `warehouses` (`id`, `name`, `mobile`, `email`, `address`, `contact_person_name`, `contact_person_email`, `contact_person_mobile`, `entry_id`, `edit_id`, `edit_at`, `deleted_id`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Office Warehouse', '0', NULL, NULL, 'Name', NULL, '0', 1, NULL, NULL, NULL, 'Active', NULL, '2024-05-23 17:47:29', '2024-05-23 17:47:29');

-- --------------------------------------------------------

--
-- Table structure for table `website_clicks`
--

CREATE TABLE `website_clicks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(20) NOT NULL,
  `page` varchar(255) DEFAULT NULL,
  `source` varchar(80) NOT NULL DEFAULT 'Direct',
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `website_clicks`
--



-- --------------------------------------------------------

--
-- Table structure for table `website_leads`
--

CREATE TABLE `website_leads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'contact',
  `name` varchar(120) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `company` varchar(150) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `source` varchar(80) NOT NULL DEFAULT 'Direct',
  `referrer` varchar(500) DEFAULT NULL,
  `landing_page` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'New',
  `note` text DEFAULT NULL,
  `handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `web_bot_hits`
--

CREATE TABLE `web_bot_hits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `hit_date` date NOT NULL,
  `bot` varchar(60) NOT NULL,
  `kind` varchar(10) NOT NULL,
  `path` varchar(255) NOT NULL,
  `status` smallint(5) UNSIGNED NOT NULL DEFAULT 200,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `web_bot_hits`
--








-- --------------------------------------------------------

--
-- Table structure for table `web_searches`
--

CREATE TABLE `web_searches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `search_date` date NOT NULL,
  `visitor` char(64) NOT NULL,
  `term` varchar(80) NOT NULL,
  `results` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `web_visits`
--

CREATE TABLE `web_visits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `visit_date` date NOT NULL,
  `visitor` char(64) NOT NULL,
  `path` varchar(255) NOT NULL,
  `route` varchar(60) NOT NULL,
  `item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(80) NOT NULL DEFAULT 'Direct',
  `device` varchar(10) NOT NULL DEFAULT 'Desktop',
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `web_visits`
--



-- --------------------------------------------------------

--
-- Table structure for table `withdrawals`
--

CREATE TABLE `withdrawals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tnx_no` varchar(20) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `attachment` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `edit_id` int(11) DEFAULT NULL,
  `edit_at` timestamp NULL DEFAULT NULL,
  `deleted_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Active','Inactive','Deleted') NOT NULL DEFAULT 'Active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `withdrawals`
--



-- --------------------------------------------------------

--
-- Table structure for table `years`
--

CREATE TABLE `years` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `years`
--

INSERT INTO `years` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, '2026', '2025-08-15 17:09:24', '2025-08-15 17:09:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `accounts_status_index` (`status`),
  ADD KEY `accounts_ledger_account_id_index` (`ledger_account_id`);

--
-- Indexes for table `account_transfers`
--
ALTER TABLE `account_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `account_transfers_account_id_index` (`account_id`),
  ADD KEY `account_transfers_from_account_id_index` (`from_account_id`),
  ADD KEY `account_transfers_date_index` (`date`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`,`username`),
  ADD KEY `idx_admins_role` (`role_id`);

--
-- Indexes for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_password_resets`
--
ALTER TABLE `admin_password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `arrear_salaries`
--
ALTER TABLE `arrear_salaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `arrear_salaries_employee_id_month_id_year_id_index` (`employee_id`,`month_id`,`year_id`);

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assets_ledger_account_id_index` (`ledger_account_id`),
  ADD KEY `assets_account_id_index` (`account_id`),
  ADD KEY `assets_disposal_account_id_index` (`disposal_account_id`);

--
-- Indexes for table `attendances`
--
ALTER TABLE `attendances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attendances_employee_date` (`employee_id`,`date`);

--
-- Indexes for table `attendance_applications`
--
ALTER TABLE `attendance_applications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance_requests`
--
ALTER TABLE `attendance_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attendance_requests_employee_id_index` (`employee_id`),
  ADD KEY `attendance_requests_status_index` (`status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_model_record_id_index` (`model`,`record_id`),
  ADD KEY `audit_logs_admin_id_index` (`admin_id`),
  ADD KEY `audit_logs_event_index` (`event`),
  ADD KEY `audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `bank_reconciliations`
--
ALTER TABLE `bank_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bank_reconciliations_account_id_statement_date_index` (`account_id`,`statement_date`),
  ADD KEY `bank_reconciliations_closed_at_index` (`closed_at`);

--
-- Indexes for table `cash_advances`
--
ALTER TABLE `cash_advances`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cheques`
--
ALTER TABLE `cheques`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cheques_payment_unique` (`module_id`,`module_invoice_id`,`deleted_at`),
  ADD UNIQUE KEY `cheques_one_open_number` (`account_id`,`cheque_no`,`live`),
  ADD KEY `cheques_status_cheque_date_index` (`status`,`cheque_date`),
  ADD KEY `cheques_account_id_status_index` (`account_id`,`status`),
  ADD KEY `cheques_party_type_party_id_index` (`party_type`,`party_id`),
  ADD KEY `cheques_cheque_no_index` (`cheque_no`),
  ADD KEY `idx_cheques_transaction_history` (`transaction_history_id`);

--
-- Indexes for table `conveyance_allowances`
--
ALTER TABLE `conveyance_allowances`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `conveyance_allowance_payments`
--
ALTER TABLE `conveyance_allowance_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conveyance_allowance_payments_account_id_index` (`account_id`),
  ADD KEY `conveyance_allowance_payments_employee_id_index` (`employee_id`);

--
-- Indexes for table `countries`
--
ALTER TABLE `countries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_advances`
--
ALTER TABLE `customer_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_advances_account_id_index` (`account_id`),
  ADD KEY `customer_advances_customer_id_index` (`customer_id`);

--
-- Indexes for table `customer_due_payments`
--
ALTER TABLE `customer_due_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_due_payments_account_id_index` (`account_id`),
  ADD KEY `customer_due_payments_customer_id_index` (`customer_id`);

--
-- Indexes for table `customer_loans`
--
ALTER TABLE `customer_loans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_loan_payments`
--
ALTER TABLE `customer_loan_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_loan_payments_account_id_index` (`account_id`);

--
-- Indexes for table `daily_reports`
--
ALTER TABLE `daily_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `deposits`
--
ALTER TABLE `deposits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `deposits_account_id_index` (`account_id`),
  ADD KEY `deposits_date_index` (`date`);

--
-- Indexes for table `deposit_cash_advances`
--
ALTER TABLE `deposit_cash_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `deposit_cash_advances_account_id_type_index` (`account_id`,`type`);

--
-- Indexes for table `depreciation_runs`
--
ALTER TABLE `depreciation_runs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `depreciation_once` (`asset_id`,`to_date`),
  ADD KEY `depreciation_runs_asset_id_index` (`asset_id`);

--
-- Indexes for table `dinos`
--
ALTER TABLE `dinos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `document_terms`
--
ALTER TABLE `document_terms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `domain_configs`
--
ALTER TABLE `domain_configs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `domain_configs_domain_unique` (`domain`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employees_status_index` (`status`),
  ADD KEY `employees_department_id_index` (`department_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expenses_category_id_index` (`category_id`),
  ADD KEY `expenses_status_date_index` (`status`,`date`),
  ADD KEY `expenses_approval_employee_index` (`approval_status`,`employee_id`),
  ADD KEY `idx_expenses_order` (`order_id`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expense_categories_ledger_account_id_index` (`ledger_account_id`);

--
-- Indexes for table `expense_details`
--
ALTER TABLE `expense_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expense_details_expense_id_index` (`expense_id`);

--
-- Indexes for table `expense_payment_histories`
--
ALTER TABLE `expense_payment_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expense_payment_histories_account_id_index` (`account_id`),
  ADD KEY `expense_payment_histories_expense_id_index` (`expense_id`);

--
-- Indexes for table `extensions`
--
ALTER TABLE `extensions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `festival_bonuses`
--
ALTER TABLE `festival_bonuses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `festival_bonuses_date_index` (`date`),
  ADD KEY `festival_bonuses_status_index` (`status`);

--
-- Indexes for table `festival_bonus_details`
--
ALTER TABLE `festival_bonus_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `fbd_bonus_employee_unique` (`festival_bonus_id`,`employee_id`),
  ADD KEY `festival_bonus_details_employee_id_index` (`employee_id`);

--
-- Indexes for table `festival_bonus_payments`
--
ALTER TABLE `festival_bonus_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `festival_bonus_payments_festival_bonus_detail_id_index` (`festival_bonus_detail_id`),
  ADD KEY `festival_bonus_payments_employee_id_index` (`employee_id`),
  ADD KEY `festival_bonus_payments_date_index` (`date`);

--
-- Indexes for table `financial_years`
--
ALTER TABLE `financial_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `financial_years_name_unique` (`name`),
  ADD KEY `financial_years_start_date_end_date_index` (`start_date`,`end_date`);

--
-- Indexes for table `forms`
--
ALTER TABLE `forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `frontends`
--
ALTER TABLE `frontends`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `general_settings`
--
ALTER TABLE `general_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `histories`
--
ALTER TABLE `histories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_entries_entry_no_unique` (`entry_no`),
  ADD KEY `journal_source_idx` (`source_type`,`source_id`,`status`),
  ADD KEY `journal_entries_date_id_index` (`date`,`id`),
  ADD KEY `journal_entries_financial_year_id_index` (`financial_year_id`),
  ADD KEY `journal_entries_source_type_index` (`source_type`),
  ADD KEY `journal_entries_module_id_index` (`module_id`),
  ADD KEY `journal_entries_reverses_entry_id_index` (`reverses_entry_id`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `journal_lines_party_type_party_id_index` (`party_type`,`party_id`),
  ADD KEY `journal_lines_journal_entry_id_index` (`journal_entry_id`),
  ADD KEY `journal_lines_ledger_account_id_index` (`ledger_account_id`);

--
-- Indexes for table `languages`
--
ALTER TABLE `languages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ledger_accounts`
--
ALTER TABLE `ledger_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ledger_accounts_code_unique` (`code`),
  ADD KEY `ledger_accounts_type_code_index` (`type`,`code`),
  ADD KEY `ledger_accounts_parent_id_index` (`parent_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loans_account_id_index` (`account_id`),
  ADD KEY `loans_employee_id_index` (`employee_id`);

--
-- Indexes for table `loan_returns`
--
ALTER TABLE `loan_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_returns_loan_id_date_index` (`loan_id`,`date`),
  ADD KEY `loan_returns_employee_id_index` (`employee_id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `login_logs_username_index` (`username`),
  ADD KEY `login_logs_event_index` (`event`),
  ADD KEY `login_logs_created_at_index` (`created_at`);

--
-- Indexes for table `mail_boxes`
--
ALTER TABLE `mail_boxes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `module_types`
--
ALTER TABLE `module_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `months`
--
ALTER TABLE `months`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notification_templates`
--
ALTER TABLE `notification_templates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `office_commissions`
--
ALTER TABLE `office_commissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `official_loans`
--
ALTER TABLE `official_loans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `official_loan_payments`
--
ALTER TABLE `official_loan_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `official_loan_payments_account_id_index` (`account_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_invoice_no_unique` (`invoice_no`),
  ADD UNIQUE KEY `orders_oid_unique` (`oid`),
  ADD KEY `orders_customer_id_index` (`customer_id`),
  ADD KEY `orders_status_date_index` (`status`,`date`),
  ADD KEY `orders_quotation_id_index` (`quotation_id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_details_product_id_index` (`product_id`),
  ADD KEY `order_details_order_id_index` (`order_id`);

--
-- Indexes for table `order_payments`
--
ALTER TABLE `order_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_payments_account_id_index` (`account_id`),
  ADD KEY `order_payments_order_id_index` (`order_id`),
  ADD KEY `order_payments_customer_id_index` (`customer_id`),
  ADD KEY `order_payments_date_index` (`date`);

--
-- Indexes for table `order_returns`
--
ALTER TABLE `order_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_returns_order_id_index` (`order_id`),
  ADD KEY `order_returns_customer_id_index` (`customer_id`);

--
-- Indexes for table `order_return_details`
--
ALTER TABLE `order_return_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_return_details_order_return_id_index` (`order_return_id`),
  ADD KEY `order_return_details_product_id_index` (`product_id`),
  ADD KEY `idx_order_return_details_order_detail` (`order_detail_id`);

--
-- Indexes for table `order_return_payments`
--
ALTER TABLE `order_return_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_return_payments_account_id_index` (`account_id`),
  ADD KEY `idx_order_return_payments_order_return` (`order_return_id`);

--
-- Indexes for table `order_supplier_payments`
--
ALTER TABLE `order_supplier_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_supplier_payments_account_id_index` (`account_id`),
  ADD KEY `order_supplier_payments_purchase_id_index` (`purchase_id`),
  ADD KEY `order_supplier_payments_supplier_id_index` (`supplier_id`),
  ADD KEY `order_supplier_payments_date_index` (`date`);

--
-- Indexes for table `over_time_allowances`
--
ALTER TABLE `over_time_allowances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `over_time_allowances_employee_id_date_index` (`employee_id`,`date`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_permission_role_role_permission` (`role_id`,`permission_id`),
  ADD KEY `fk_permission_role_permission_id` (`permission_id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `products_status_index` (`status`),
  ADD KEY `products_product_category_id_index` (`product_category_id`),
  ADD KEY `products_product_brand_id_index` (`product_brand_id`);

--
-- Indexes for table `product_brands`
--
ALTER TABLE `product_brands`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_damages`
--
ALTER TABLE `product_damages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_damages_product_id_index` (`product_id`);

--
-- Indexes for table `product_stocks`
--
ALTER TABLE `product_stocks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_stocks_product_id_type_status_index` (`product_id`,`type`,`status`),
  ADD KEY `product_stocks_purchase_detail_id_index` (`purchase_detail_id`);

--
-- Indexes for table `provident_fund_transactions`
--
ALTER TABLE `provident_fund_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provident_fund_transactions_employee_id_date_index` (`employee_id`,`date`),
  ADD KEY `provident_fund_transactions_type_index` (`type`),
  ADD KEY `provident_fund_transactions_salary_generate_id_index` (`salary_generate_id`),
  ADD KEY `provident_fund_transactions_share_index` (`share`);

--
-- Indexes for table `purchase_details`
--
ALTER TABLE `purchase_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_details_product_id_index` (`product_id`),
  ADD KEY `purchase_details_purchase_id_index` (`purchase_id`);

--
-- Indexes for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_returns_purchase_id_index` (`purchase_id`),
  ADD KEY `purchase_returns_supplier_id_index` (`supplier_id`);

--
-- Indexes for table `purchase_return_details`
--
ALTER TABLE `purchase_return_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_return_details_purchase_return_id_index` (`purchase_return_id`),
  ADD KEY `purchase_return_details_product_id_index` (`product_id`),
  ADD KEY `fk_purchase_return_details_purchase_detail_id` (`purchase_detail_id`);

--
-- Indexes for table `purchase_return_payments`
--
ALTER TABLE `purchase_return_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_return_payments_account_id_index` (`account_id`),
  ADD KEY `fk_purchase_return_payments_purchase_return_id` (`purchase_return_id`);

--
-- Indexes for table `purchses`
--
ALTER TABLE `purchses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchses_supplier_id_index` (`supplier_id`),
  ADD KEY `purchses_status_date_index` (`status`,`date`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quotations_customer_id_index` (`customer_id`),
  ADD KEY `quotations_status_date_index` (`status`,`date`),
  ADD KEY `quotations_approval_employee_index` (`approval_status`,`employee_id`);

--
-- Indexes for table `quotation_details`
--
ALTER TABLE `quotation_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quotation_details_quotation_id_index` (`quotation_id`),
  ADD KEY `quotation_details_product_id_index` (`product_id`);

--
-- Indexes for table `requisitions`
--
ALTER TABLE `requisitions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requisitions_employee_id_index` (`employee_id`),
  ADD KEY `requisitions_status_date_index` (`status`,`date`),
  ADD KEY `requisitions_approval_employee_index` (`approval_status`,`employee_id`),
  ADD KEY `requisitions_closed_at_index` (`closed_at`);

--
-- Indexes for table `requisition_details`
--
ALTER TABLE `requisition_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requisition_details_requisition_id_index` (`requisition_id`),
  ADD KEY `requisition_details_product_id_index` (`product_id`);

--
-- Indexes for table `return_cash_advances`
--
ALTER TABLE `return_cash_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `return_cash_advances_account_id_index` (`account_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salary_advances`
--
ALTER TABLE `salary_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `salary_advances_account_id_index` (`account_id`),
  ADD KEY `salary_advances_employee_id_index` (`employee_id`);

--
-- Indexes for table `salary_bonus_setups`
--
ALTER TABLE `salary_bonus_setups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salary_deductions`
--
ALTER TABLE `salary_deductions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salary_generates`
--
ALTER TABLE `salary_generates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `salary_generates_one_live_sheet` (`employee_id`,`month_id`,`year_id`,`live`);

--
-- Indexes for table `salary_increments`
--
ALTER TABLE `salary_increments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `salary_increments_employee_id_date_index` (`employee_id`,`date`),
  ADD KEY `salary_increments_effective_year_id_effective_month_id_index` (`effective_year_id`,`effective_month_id`);

--
-- Indexes for table `salary_payment_histories`
--
ALTER TABLE `salary_payment_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `salary_payment_histories_account_id_index` (`account_id`),
  ADD KEY `salary_payment_histories_employee_id_index` (`employee_id`),
  ADD KEY `idx_salary_payment_histories_salary_gen` (`salary_generate_id`);

--
-- Indexes for table `salary_setups`
--
ALTER TABLE `salary_setups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salary_types`
--
ALTER TABLE `salary_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_invoices`
--
ALTER TABLE `service_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `service_invoices_invoice_no_unique` (`invoice_no`),
  ADD KEY `service_invoices_customer_id_index` (`customer_id`),
  ADD KEY `service_invoices_status_index` (`status`),
  ADD KEY `service_invoices_approval_employee_index` (`approval_status`,`employee_id`);

--
-- Indexes for table `service_invoice_payments`
--
ALTER TABLE `service_invoice_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_invoice_payments_account_id_index` (`account_id`),
  ADD KEY `service_invoice_payments_service_invoice_id_index` (`service_invoice_id`),
  ADD KEY `service_invoice_payments_customer_id_index` (`customer_id`);

--
-- Indexes for table `settlements`
--
ALTER TABLE `settlements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `settlements_account_id_type_index` (`account_id`,`type`),
  ADD KEY `idx_settlements_user` (`user_id`);

--
-- Indexes for table `sms_configs`
--
ALTER TABLE `sms_configs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sms_configs_code_unique` (`senderid`);

--
-- Indexes for table `sms_histories`
--
ALTER TABLE `sms_histories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stocks`
--
ALTER TABLE `stocks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `supplier_advances`
--
ALTER TABLE `supplier_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_advances_account_id_index` (`account_id`),
  ADD KEY `supplier_advances_supplier_id_index` (`supplier_id`);

--
-- Indexes for table `supplier_due_payments`
--
ALTER TABLE `supplier_due_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_due_payments_account_id_index` (`account_id`),
  ADD KEY `supplier_due_payments_supplier_id_index` (`supplier_id`);

--
-- Indexes for table `support_attachments`
--
ALTER TABLE `support_attachments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_support_tickets_user` (`user_id`);

--
-- Indexes for table `tax_deductions`
--
ALTER TABLE `tax_deductions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tax_deductions_payment_idx` (`payment_table`,`payment_id`),
  ADD KEY `tax_deductions_direction_date_idx` (`direction`,`date`),
  ADD KEY `tax_deductions_account_id_index` (`account_id`),
  ADD KEY `idx_tax_deductions_document_party` (`document_id`,`party_id`);

--
-- Indexes for table `transaction_histories`
--
ALTER TABLE `transaction_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaction_histories_account_id_index` (`account_id`),
  ADD KEY `transaction_histories_client_id_index` (`client_id`),
  ADD KEY `transaction_histories_module_id_index` (`module_id`),
  ADD KEY `transaction_histories_date_index` (`date`),
  ADD KEY `transaction_histories_reconciliation_id_index` (`reconciliation_id`),
  ADD KEY `idx_transaction_histories_module_invoice` (`module_id`,`module_invoice_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_mobile_unique` (`mobile`),
  ADD KEY `users_type_status_index` (`type`,`status`);

--
-- Indexes for table `user_infos`
--
ALTER TABLE `user_infos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_logins`
--
ALTER TABLE `user_logins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `warehouses`
--
ALTER TABLE `warehouses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `website_clicks`
--
ALTER TABLE `website_clicks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `website_clicks_created_at_type_index` (`created_at`,`type`);

--
-- Indexes for table `website_leads`
--
ALTER TABLE `website_leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `website_leads_created_at_index` (`created_at`),
  ADD KEY `website_leads_status_index` (`status`);

--
-- Indexes for table `web_bot_hits`
--
ALTER TABLE `web_bot_hits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `web_bot_hits_hit_date_kind_bot_index` (`hit_date`,`kind`,`bot`);

--
-- Indexes for table `web_searches`
--
ALTER TABLE `web_searches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `web_searches_search_date_term_index` (`search_date`,`term`);

--
-- Indexes for table `web_visits`
--
ALTER TABLE `web_visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `web_visits_visit_date_source_index` (`visit_date`,`source`),
  ADD KEY `web_visits_visit_date_route_item_id_index` (`visit_date`,`route`,`item_id`);

--
-- Indexes for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `withdrawals_account_id_index` (`account_id`),
  ADD KEY `withdrawals_date_index` (`date`);

--
-- Indexes for table `years`
--
ALTER TABLE `years`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `account_transfers`
--
ALTER TABLE `account_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_password_resets`
--
ALTER TABLE `admin_password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `arrear_salaries`
--
ALTER TABLE `arrear_salaries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=377;

--
-- AUTO_INCREMENT for table `attendances`
--
ALTER TABLE `attendances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_applications`
--
ALTER TABLE `attendance_applications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_requests`
--
ALTER TABLE `attendance_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bank_reconciliations`
--
ALTER TABLE `bank_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cash_advances`
--
ALTER TABLE `cash_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cheques`
--
ALTER TABLE `cheques`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `conveyance_allowances`
--
ALTER TABLE `conveyance_allowances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `conveyance_allowance_payments`
--
ALTER TABLE `conveyance_allowance_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=479;

--
-- AUTO_INCREMENT for table `countries`
--
ALTER TABLE `countries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `customer_advances`
--
ALTER TABLE `customer_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_due_payments`
--
ALTER TABLE `customer_due_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_loans`
--
ALTER TABLE `customer_loans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=356;

--
-- AUTO_INCREMENT for table `customer_loan_payments`
--
ALTER TABLE `customer_loan_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=397;

--
-- AUTO_INCREMENT for table `daily_reports`
--
ALTER TABLE `daily_reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=233;

--
-- AUTO_INCREMENT for table `deposits`
--
ALTER TABLE `deposits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deposit_cash_advances`
--
ALTER TABLE `deposit_cash_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=340;

--
-- AUTO_INCREMENT for table `depreciation_runs`
--
ALTER TABLE `depreciation_runs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=335;

--
-- AUTO_INCREMENT for table `dinos`
--
ALTER TABLE `dinos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `document_terms`
--
ALTER TABLE `document_terms`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `domain_configs`
--
ALTER TABLE `domain_configs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `expense_details`
--
ALTER TABLE `expense_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expense_payment_histories`
--
ALTER TABLE `expense_payment_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `extensions`
--
ALTER TABLE `extensions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `festival_bonuses`
--
ALTER TABLE `festival_bonuses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=177;

--
-- AUTO_INCREMENT for table `festival_bonus_details`
--
ALTER TABLE `festival_bonus_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1931;

--
-- AUTO_INCREMENT for table `festival_bonus_payments`
--
ALTER TABLE `festival_bonus_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=323;

--
-- AUTO_INCREMENT for table `financial_years`
--
ALTER TABLE `financial_years`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=428;

--
-- AUTO_INCREMENT for table `forms`
--
ALTER TABLE `forms`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `frontends`
--
ALTER TABLE `frontends`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=317;

--
-- AUTO_INCREMENT for table `general_settings`
--
ALTER TABLE `general_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `histories`
--
ALTER TABLE `histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=123;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `languages`
--
ALTER TABLE `languages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ledger_accounts`
--
ALTER TABLE `ledger_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1280;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_returns`
--
ALTER TABLE `loan_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mail_boxes`
--
ALTER TABLE `mail_boxes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=231;

--
-- AUTO_INCREMENT for table `module_types`
--
ALTER TABLE `module_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `months`
--
ALTER TABLE `months`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notification_templates`
--
ALTER TABLE `notification_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `office_commissions`
--
ALTER TABLE `office_commissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `official_loans`
--
ALTER TABLE `official_loans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=499;

--
-- AUTO_INCREMENT for table `official_loan_payments`
--
ALTER TABLE `official_loan_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=477;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_payments`
--
ALTER TABLE `order_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_returns`
--
ALTER TABLE `order_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_return_details`
--
ALTER TABLE `order_return_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_return_payments`
--
ALTER TABLE `order_return_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1337;

--
-- AUTO_INCREMENT for table `order_supplier_payments`
--
ALTER TABLE `order_supplier_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `over_time_allowances`
--
ALTER TABLE `over_time_allowances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=798;

--
-- AUTO_INCREMENT for table `permission_role`
--
ALTER TABLE `permission_role`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8865;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_brands`
--
ALTER TABLE `product_brands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_damages`
--
ALTER TABLE `product_damages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=424;

--
-- AUTO_INCREMENT for table `product_stocks`
--
ALTER TABLE `product_stocks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `provident_fund_transactions`
--
ALTER TABLE `provident_fund_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2311;

--
-- AUTO_INCREMENT for table `purchase_details`
--
ALTER TABLE `purchase_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_return_details`
--
ALTER TABLE `purchase_return_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_return_payments`
--
ALTER TABLE `purchase_return_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1223;

--
-- AUTO_INCREMENT for table `purchses`
--
ALTER TABLE `purchses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotation_details`
--
ALTER TABLE `quotation_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `requisitions`
--
ALTER TABLE `requisitions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `requisition_details`
--
ALTER TABLE `requisition_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `return_cash_advances`
--
ALTER TABLE `return_cash_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=250;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `salary_advances`
--
ALTER TABLE `salary_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `salary_bonus_setups`
--
ALTER TABLE `salary_bonus_setups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `salary_deductions`
--
ALTER TABLE `salary_deductions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT for table `salary_generates`
--
ALTER TABLE `salary_generates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3249;

--
-- AUTO_INCREMENT for table `salary_increments`
--
ALTER TABLE `salary_increments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=213;

--
-- AUTO_INCREMENT for table `salary_payment_histories`
--
ALTER TABLE `salary_payment_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=370;

--
-- AUTO_INCREMENT for table `salary_setups`
--
ALTER TABLE `salary_setups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=163;

--
-- AUTO_INCREMENT for table `salary_types`
--
ALTER TABLE `salary_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=163;

--
-- AUTO_INCREMENT for table `service_invoices`
--
ALTER TABLE `service_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_invoice_payments`
--
ALTER TABLE `service_invoice_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settlements`
--
ALTER TABLE `settlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2814;

--
-- AUTO_INCREMENT for table `sms_configs`
--
ALTER TABLE `sms_configs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sms_histories`
--
ALTER TABLE `sms_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stocks`
--
ALTER TABLE `stocks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscribers`
--
ALTER TABLE `subscribers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier_advances`
--
ALTER TABLE `supplier_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier_due_payments`
--
ALTER TABLE `supplier_due_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1330;

--
-- AUTO_INCREMENT for table `support_attachments`
--
ALTER TABLE `support_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `support_messages`
--
ALTER TABLE `support_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `tax_deductions`
--
ALTER TABLE `tax_deductions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaction_histories`
--
ALTER TABLE `transaction_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_infos`
--
ALTER TABLE `user_infos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_logins`
--
ALTER TABLE `user_logins`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `website_clicks`
--
ALTER TABLE `website_clicks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `website_leads`
--
ALTER TABLE `website_leads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=145;

--
-- AUTO_INCREMENT for table `web_bot_hits`
--
ALTER TABLE `web_bot_hits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `web_searches`
--
ALTER TABLE `web_searches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `web_visits`
--
ALTER TABLE `web_visits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `withdrawals`
--
ALTER TABLE `withdrawals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `years`
--
ALTER TABLE `years`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=259;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `accounts`
--
ALTER TABLE `accounts`
  ADD CONSTRAINT `fk_accounts_ledger_account_id` FOREIGN KEY (`ledger_account_id`) REFERENCES `ledger_accounts` (`id`);

--
-- Constraints for table `admins`
--
ALTER TABLE `admins`
  ADD CONSTRAINT `fk_admins_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `bank_reconciliations`
--
ALTER TABLE `bank_reconciliations`
  ADD CONSTRAINT `fk_bank_reconciliations_account_id` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`);

--
-- Constraints for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD CONSTRAINT `fk_expense_categories_ledger_account_id` FOREIGN KEY (`ledger_account_id`) REFERENCES `ledger_accounts` (`id`);

--
-- Constraints for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `fk_journal_entries_financial_year_id` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`);

--
-- Constraints for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `fk_journal_lines_journal_entry_id` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`),
  ADD CONSTRAINT `fk_journal_lines_ledger_account_id` FOREIGN KEY (`ledger_account_id`) REFERENCES `ledger_accounts` (`id`);

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `fk_order_details_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `fk_order_details_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `order_payments`
--
ALTER TABLE `order_payments`
  ADD CONSTRAINT `fk_order_payments_account_id` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `fk_order_payments_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `order_returns`
--
ALTER TABLE `order_returns`
  ADD CONSTRAINT `fk_order_returns_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `order_return_details`
--
ALTER TABLE `order_return_details`
  ADD CONSTRAINT `fk_order_return_details_order_detail_id` FOREIGN KEY (`order_detail_id`) REFERENCES `order_details` (`id`),
  ADD CONSTRAINT `fk_order_return_details_order_return_id` FOREIGN KEY (`order_return_id`) REFERENCES `order_returns` (`id`);

--
-- Constraints for table `order_return_payments`
--
ALTER TABLE `order_return_payments`
  ADD CONSTRAINT `fk_order_return_payments_order_return_id` FOREIGN KEY (`order_return_id`) REFERENCES `order_returns` (`id`);

--
-- Constraints for table `order_supplier_payments`
--
ALTER TABLE `order_supplier_payments`
  ADD CONSTRAINT `fk_order_supplier_payments_account_id` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `fk_order_supplier_payments_purchase_id` FOREIGN KEY (`purchase_id`) REFERENCES `purchses` (`id`);

--
-- Constraints for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD CONSTRAINT `fk_permission_role_permission_id` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_permission_role_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_details`
--
ALTER TABLE `purchase_details`
  ADD CONSTRAINT `fk_purchase_details_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_purchase_details_purchase_id` FOREIGN KEY (`purchase_id`) REFERENCES `purchses` (`id`);

--
-- Constraints for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  ADD CONSTRAINT `fk_purchase_returns_purchase_id` FOREIGN KEY (`purchase_id`) REFERENCES `purchses` (`id`);

--
-- Constraints for table `purchase_return_details`
--
ALTER TABLE `purchase_return_details`
  ADD CONSTRAINT `fk_purchase_return_details_purchase_detail_id` FOREIGN KEY (`purchase_detail_id`) REFERENCES `purchase_details` (`id`),
  ADD CONSTRAINT `fk_purchase_return_details_purchase_return_id` FOREIGN KEY (`purchase_return_id`) REFERENCES `purchase_returns` (`id`);

--
-- Constraints for table `purchase_return_payments`
--
ALTER TABLE `purchase_return_payments`
  ADD CONSTRAINT `fk_purchase_return_payments_purchase_return_id` FOREIGN KEY (`purchase_return_id`) REFERENCES `purchase_returns` (`id`);

--
-- Constraints for table `quotation_details`
--
ALTER TABLE `quotation_details`
  ADD CONSTRAINT `fk_quotation_details_quotation_id` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`);

--
-- Constraints for table `requisition_details`
--
ALTER TABLE `requisition_details`
  ADD CONSTRAINT `fk_requisition_details_requisition_id` FOREIGN KEY (`requisition_id`) REFERENCES `requisitions` (`id`);

--
-- Constraints for table `transaction_histories`
--
ALTER TABLE `transaction_histories`
  ADD CONSTRAINT `fk_transaction_histories_account_id` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
