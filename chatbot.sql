-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 22, 2025 at 04:16 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `chatbot`
--

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('pending','checked','spam') DEFAULT 'pending',
  `has_phone` tinyint(1) DEFAULT 0,
  `has_email` tinyint(1) DEFAULT 0,
  `has_address` tinyint(1) DEFAULT 0,
  `contact_notified` tinyint(1) DEFAULT 0,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `user_id`, `status`, `has_phone`, `has_email`, `has_address`, `contact_notified`, `notes`, `created_at`) VALUES
(1, 1, 'checked', 1, 0, 0, 0, NULL, '2025-08-20 06:42:48');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender` enum('user','bot') NOT NULL,
  `content` text NOT NULL,
  `extracted_phone` varchar(32) DEFAULT NULL,
  `extracted_email` varchar(128) DEFAULT NULL,
  `extracted_address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender`, `content`, `extracted_phone`, `extracted_email`, `extracted_address`, `created_at`) VALUES
(1, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 06:42:55'),
(2, 1, 'bot', 'Cảm ơn bạn! Bạn có thể để lại SĐT, email hoặc địa chỉ để mình liên hệ nhanh hơn nha.', NULL, NULL, NULL, '2025-08-20 06:42:55'),
(3, 1, 'user', 'mày ngu', NULL, NULL, NULL, '2025-08-20 06:43:12'),
(4, 1, 'bot', 'Cảm ơn bạn! Bạn có thể để lại SĐT, email hoặc địa chỉ để mình liên hệ nhanh hơn nha.', NULL, NULL, NULL, '2025-08-20 06:43:12'),
(5, 1, 'user', '0528934340', '0528934340', NULL, NULL, '2025-08-20 06:43:30'),
(6, 1, 'bot', 'Mình đã nhận được thông tin liên hệ của bạn, tư vấn sẽ gọi lại sớm!', NULL, NULL, NULL, '2025-08-20 06:43:30'),
(7, 1, 'user', 'xin chào', NULL, NULL, NULL, '2025-08-20 07:37:50'),
(8, 1, 'bot', 'Mình đã nhận được thông tin liên hệ của bạn, tư vấn sẽ gọi lại sớm!', NULL, NULL, NULL, '2025-08-20 07:37:51'),
(9, 1, 'user', 'hả', NULL, NULL, NULL, '2025-08-20 07:38:00'),
(10, 1, 'bot', 'Mình đã nhận được thông tin liên hệ của bạn, tư vấn sẽ gọi lại sớm!', NULL, NULL, NULL, '2025-08-20 07:38:00'),
(11, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 07:41:11'),
(12, 1, 'bot', 'Mình đã nhận được thông tin liên hệ của bạn, tư vấn sẽ gọi lại sớm!', NULL, NULL, NULL, '2025-08-20 07:41:11'),
(13, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 07:49:07'),
(14, 1, 'bot', 'Xin lỗi, hiện tại mình chưa trả lời được.', NULL, NULL, NULL, '2025-08-20 07:49:08'),
(15, 1, 'user', 'sao ko trả lời đc :(', NULL, NULL, NULL, '2025-08-20 07:49:14'),
(16, 1, 'bot', 'Xin lỗi, hiện tại mình chưa trả lời được.', NULL, NULL, NULL, '2025-08-20 07:49:16'),
(17, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 07:50:03'),
(18, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 07:50:14'),
(19, 1, 'bot', 'Xin lỗi, hiện tại mình chưa trả lời được.', NULL, NULL, NULL, '2025-08-20 07:50:15'),
(20, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 07:51:25'),
(21, 1, 'bot', 'Lỗi API: You exceeded your current quota, please check your plan and billing details. For more information on this error, read the docs: https://platform.openai.com/docs/guides/error-codes/api-errors.', NULL, NULL, NULL, '2025-08-20 07:51:26'),
(22, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-20 08:52:00'),
(23, 1, 'bot', 'Lỗi API: You exceeded your current quota, please check your plan and billing details. For more information on this error, read the docs: https://platform.openai.com/docs/guides/error-codes/api-errors.', NULL, NULL, NULL, '2025-08-20 08:52:01'),
(24, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-22 01:45:01'),
(25, 1, 'bot', 'Xin chào! Tôi rất hân hấn được giúp đỡ bạn với các vấn đề về mỹ phẩm. Bạn có nhu cầu hỏi gì hôm nay?', NULL, NULL, NULL, '2025-08-22 01:45:07'),
(26, 1, 'user', 'chỉ tui cách nuôi mèo', NULL, NULL, NULL, '2025-08-22 01:45:19'),
(27, 1, 'bot', 'Tham khảo các sản phẩm mỹ phẩm cho người yêu mèo! 🐱💄', NULL, NULL, NULL, '2025-08-22 01:45:23'),
(28, 1, 'user', 'ngu vc', NULL, NULL, NULL, '2025-08-22 01:45:32'),
(29, 1, 'bot', 'Chào bạn! Tôi là trợ lý tư vấn mỹ phẩm, sẵn sàng giúp đỡ các vấn đề về mỹ phẩm. Bạn cần tư vấn về sản phẩm gì hôm nay?', NULL, NULL, NULL, '2025-08-22 01:45:38'),
(30, 1, 'user', 'mỹ phẩm có tác dụng gì', NULL, NULL, NULL, '2025-08-22 02:03:31'),
(31, 1, 'bot', 'Mỹ phẩm giúp chúng ta trông đẹp hơn, tự tin hơn, và nâng cao vẻ ngoài của mình!', NULL, NULL, NULL, '2025-08-22 02:03:39'),
(32, 1, 'user', 'các chất Canxi,  Mangan,  Kali,  Natri;  các Vitamin  nhóm  B,  C,  E,  K;  nhiều  loại axit  amin thiết  yếu  như  Phenylalanine,  Isoleucine,  Valine,  Leucine,  Lysine,  Arginine, Saponin,  Anthocyanins,  Kaempferol  và  Quercetin;  nhóm  Omega  3,  6,  9;  Acid  palmitic,  Acid  stearic, Acid folic, Triterpenoids, chất phenolic, butylated hydroxytoluene và catechin', NULL, NULL, NULL, '2025-08-22 02:04:40'),
(33, 1, 'bot', 'Wow! That\'s a long list of ingredients!\n\nAs a beauty consultant, I can tell you that many of these ingredients are commonly found in skincare and haircare products. Let me highlight some of the most interesting ones:\n\n* Omega 3, 6, 9: These essential fatty acids are great for nourishing your skin and scalp.\n* Vitamin C: A powerful antioxidant that helps brighten and even out your complexion.\n* Kaempferol and Quercetin: Both flavonoids with anti-inflammatory properties, perfect for soothing sensitive skin.\n* Saponin: A natural cleansing agent that can help purify the skin without stripping it of its natural oils.\n* Triterpenoids: These compounds have been shown to have antimicrobial and antioxidant effects, making them great for acne-prone skin.\n\nRemember to always check the ingredient list on any product you\'re considering, as some ingredients may be more suitable for your skin type than others.', NULL, NULL, NULL, '2025-08-22 02:05:12'),
(34, 1, 'user', 'các chất này giúp ít gì cho da Canxi,  Mangan,  Kali,  Natri;  các Vitamin  nhóm  B,  C,  E,  K;  nhiều  loại axit  amin thiết  yếu  như  Phenylalanine,  Isoleucine,  Valine,  Leucine,  Lysine,  Arginine, Saponin,  Anthocyanins,  Kaempferol  và  Quercetin;  nhóm  Omega  3,  6,  9;  Acid  palmitic,  Acid  stearic, Acid folic, Triterpenoids, chất phenolic, butylated hydroxytoluene và catechin', NULL, NULL, NULL, '2025-08-22 02:05:13'),
(35, 1, 'bot', 'Chào! Các chất này đều có lợi ích cho da:\n\n* Canxi, Mangan, Kali, Natri giúp duy trì độ ẩm, đàn hồi và chống lại stress cho da.\n* Vitamin B giúp sản xuất collagen, vitamin C là antioxidant, vitamin E giúp giảm thiểu tác hại của tia UV, vitamin K giúp ngăn ngừa chảy máu.\n* Axit amin thiết yếu giúp xây dựng collagen, elastin và tế bào mới, cải thiện độ đàn hồi và chống lại stress cho da.\n* Saponin, Anthocyanins, Kaempferol, Quercetin là chất chống oxy hóa, giúp giảm thiểu tác hại của tia UV và ngăn ngừa tổn thương da.\n* Omega 3, 6, 9 giúp dưỡng ẩm, giảm viêm và cải thiện độ đàn hồi cho da.\n* Acid palmitic, Acid stearic giúp tạo lớp màng bảo vệ cho da, acid folic giúp sản xuất collagen.\n* Triterpenoids là chất chống oxy hóa, chất phenolic giúp giảm thiểu tác hại của tia UV và ngăn ngừa tổn thương da.\n* Butylated hydroxytoluene và catechin giúp chống lại stress, giảm viêm và cải thiện độ đàn hồi cho da.\n\nTóm lại, các chất này đều có lợi ích cho da, từ duy trì độ ẩm đến chống lại stress, giảm thiểu tác hại của tia UV và ngăn ngừa tổn thương da.', NULL, NULL, NULL, '2025-08-22 02:06:02'),
(36, 1, 'user', 'chào cuy', NULL, NULL, NULL, '2025-08-22 02:06:02'),
(37, 1, 'bot', 'Chào bạn! Tôi rất vui khi được giúp đỡ về các vấn đề mỹ phẩm. Bạn có vấn đề gì về mỹ phẩm hay muốn tìm hiểu thêm về một sản phẩm nào? Đừng ngần ngại hỏi, tôi sẽ giúp bạn với niềm tin! 😊', NULL, NULL, NULL, '2025-08-22 02:06:12'),
(38, 1, 'user', 'hello', NULL, NULL, NULL, '2025-08-22 02:06:12'),
(39, 1, 'bot', 'Chào bạn! Xinh đẹp như một viên ngọc!\n\nTôi là một trợ lý tư vấn mỹ phẩm, rất hân hạnh được giúp đỡ bạn trong việc lựa chọn những sản phẩm mỹ phẩm phù hợp với nhu cầu và tình trạng da của bạn.\n\nBây giờ, có thể bạn đang tìm kiếm một số gợi ý về một sản phẩm gì? Hay có thể bạn đang lo lắng về một vấn đề nào đó về mỹ phẩm?\n\nXin hãy chia sẻ suy nghĩ và mong muốn của bạn, tôi sẽ尽力 giúp đỡ!', NULL, NULL, NULL, '2025-08-22 02:06:28'),
(40, 1, 'user', 'các chất này làm được gì ?Canxi,  Mangan,  Kali,  Natri;  các Vitamin  nhóm  B,  C,  E,  K;  nhiều  loại axit  amin thiết  yếu  như  Phenylalanine,  Isoleucine,  Valine,  Leucine,  Lysine,  Arginine, Saponin,  Anthocyanins,  Kaempferol  và  Quercetin;  nhóm  Omega  3,  6,  9;  Acid  palmitic,  Acid  stearic, Acid folic, Triterpenoids, chất phenolic, butylated hydroxytoluene và catechin', NULL, NULL, NULL, '2025-08-22 02:06:37'),
(41, 1, 'bot', 'Chào bạn! 😊\n\nCác chất này là thành phần chính của một sản phẩm mỹ phẩm, cụ thể là một loại serum dưỡng da. Mỗi chất đều có chức năng riêng để đem lại lợi ích cho làn da:\n\n1. Canxi: giúp cân bằng pH da, giảm thiểu tình trạng da bị khô, căng và nhăn.\n2. Mangan: tham gia vào quá trình sản xuất collagen, giúp da thêm trắng, mịn và săn.\n3. Kali: hỗ trợ vào việc giải quyết vấn đề chảy xệ (sagging) và giãn da (stretch marks).\n4. Natri: giúp cân bằng độ ẩm trong da, ngăn ngừa tình trạng da bị khô, căng và nhăn.\n5. Vitamin B: tham gia vào quá trình sản xuất collagen, giúp da thêm trắng, mịn và săn.\n6. Vitamin C: tăng cường khả năng chống oxy hóa, bảo vệ da khỏi tác hại của tia cực tím (UV) và môi trường ô nhiễm.\n7. Vitamin E: kháng lại tổn thương da do oxy hóa, giảm thiểu tình trạng da bị khô, căng và nhăn.\n8. Vitamin K: tham gia vào quá trình sản xuất collagen, giúp da thêm trắng, mịn và săn.\n\n1. Axit amin thiết yếu (Phenylalanine, Isoleucine, Valine, Leucine, Lysine, Arginine): tham gia vào quá trình sản xuất protein, giúp da thêm trắng, mịn và săn.\n2. Saponin: có tác dụng thanh lọc da, giảm thiểu tình trạng da bị bẩn (dull).\n3. Anthocyanins: là một loại flavonoid, tham gia vào quá trình chống oxy hóa, bảo vệ da khỏi tác hại của tia cực tím (UV) và môi trường ô nhiễm.\n4. Kaempferol & Quercetin: hai loại flavonoid khác nhau, tham gia vào quá trình chống oxy hóa, bảo vệ da khỏi tác hại của tia cực tím (UV) và môi trường ô nhiễm.\n\n1. Omega 3, 6, 9: có thể giúp giảm thiểu tình trạng viêm da (inflammation), làm da thêm trắng, mịn và săn.\n2. Acid palmitic & stearic: tham gia vào quá trình sản xuất collagen, giúp da thêm trắng, mịn và săn.\n3. Acid folic: tham gia vào quá trình sản xuất protein, giúp da thêm trắng, mịn và săn.\n4. Triterpenoids: có thể giúp giảm thiểu tình trạng viêm da (inflammation), làm da thêm trắng, mịn và săn.\n\n1. Chất phenolic: tham gia vào quá trình chống oxy hóa, bảo vệ da khỏi tác hại của tia cực tím (UV) và môi trường ô nhiễm.\n2. Butylated hydroxytoluene (BHT): là một chất chống oxy hóa, giúp giảm thiểu tình trạng da bị bẩn (dull).\n3. Catechin: có thể giúp giảm thiểu tình trạng viêm da (inflammation), làm da thêm trắng, mịn và săn.\n\nTóm lại, các chất này đều có chức năng riêng để đem lại lợi ích cho làn da, giúp da thêm trắng, mịn, săn và khỏe mạnh. 🌸', NULL, NULL, NULL, '2025-08-22 02:08:30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `external_id` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `external_id`, `created_at`) VALUES
(1, '824313de72dfcf04', '2025-08-20 06:42:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversation_id` (`conversation_id`);
ALTER TABLE `messages` ADD FULLTEXT KEY `ft_content` (`content`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `external_id` (`external_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
