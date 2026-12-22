create schema araiini;
use araiini;
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `material_id` varchar(20) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `type_id` int(11) DEFAULT NULL,
  `cost` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `amount` int(11) DEFAULT 0,
  `reorder_point` int(10) NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `image` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `material_id`, `description`, `type_id`, `cost`, `selling_price`, `amount`, `reorder_point`, `status`, `image`) VALUES
(6, 'DT001', 'ADIDAS ADIZERO BOSTON 13', 1, 3480.00, 5800.00, -2, 10, 'Active', 'https://assets.adidas.com/images/w_500,f_auto,q_auto/1b826951503e46a19cd8431f95897df9_9366/Adizero_Boston_13_EQT_Shoes_White_JR4791_01_00_standard.jpg'),
(7, 'DT002', 'Asics NOVABLAST 5 LITE-SHOW', 1, 3300.00, 5500.00, 10, 10, 'Active', 'https://bananarun.com/media/catalog/product/1/0/1011c119_400_sl_lt_glb.jpg?w=1200'),
(8, 'DT003', 'Hoka CLIFTON 10', 1, 3594.00, 5990.00, 30, 10, 'Active', 'http://hoka.co.th/cdn/shop/files/hoka-clifton-10-menrev-online-9488171_d7cdfb64-6340-4193-904b-3cf9b2f87eb6.jpg?v=1762782030'),
(9, 'DT004', 'New Balance 1080 V.15', 1, 3600.00, 6000.00, 84, 10, 'Active', 'https://www.rev.co.th/cdn/shop/files/M10805MD-0_page3.jpg?v=1772282748&width=1780'),
(10, 'DT005', 'Nike Pegasus 41', 1, 3240.00, 5400.00, 63, 10, 'Active', 'https://static.nike.com/a/images/t_PDP_1728_v1/f_auto,q_auto:eco,u_9ddf04c7-2a9a-4d76-add1-d15af8f0263d,c_scale,fl_relative,w_1.0,h_1.0,fl_layer_apply/2caa40d0-6887-4844-9431-5004b0a1e317/AIR+ZOOM+PEGASUS+41.png'),
(11, 'TP001', 'ADIDAS Adizero Evo SL', 2, 3480.00, 5800.00, 199, 10, 'Active', 'https://assets.adidas.com/images/w_500,f_auto,q_auto/b40f570a26144541bd73e1ee967ce5b1_9366/Adizero_EVO_SL_JH6206_HM1.jpg'),
(12, 'TP002', 'Asics MAGIC SPEED 5', 2, 4140.00, 6900.00, 98, 10, 'Active', 'https://images.asics.com/is/image/asics/1013A183_100_SL_LT_GLB?$sfcc-product$'),
(13, 'TP003', 'Hoka Mach X 3', 2, 4494.00, 7490.00, 98, 10, 'Active', 'https://hoka.co.th/cdn/shop/files/hoka-mach-x-3-rev-online-9043828.jpg?v=1762762257&width=1920'),
(14, 'TP004', 'New Balance Rebel V.5', 2, 3180.00, 5300.00, 94, 10, 'Active', 'https://cdn.shopify.com/s/files/1/0570/3041/0402/files/New_Balance-M-Rebel_v5-pair.jpg?v=1751989247'),
(16, 'TP005', 'Nike Zoom Fly 6', 2, 3780.00, 6300.00, 143, 10, 'Active', 'https://static.nike.com/a/images/t_PDP_1728_v1/f_auto,q_auto:eco,u_9ddf04c7-2a9a-4d76-add1-d15af8f0263d,c_scale,fl_relative,w_1.0,h_1.0,fl_layer_apply/d504ce9c-b30c-4525-b240-842b8a1b4ac0/ZOOM+FLY+6.png'),
(17, 'RS001', 'ADIDAS PRIME X 2.0 STRUNG', 3, 5760.00, 9600.00, 99, 10, 'Active', 'https://assets.adidas.com/images/c_fill,g_auto,w_1200,h_630,f_auto,q_auto/w_500,f_auto,q_auto/351516f0154c4b618845c7550a5d87c8_9366/Adizero_Prime_X_2.0_STRUNG_Shoes_White_IH5682_HM1.jpg'),
(18, 'RS002', 'Asics METASPEED SKY+', 3, 5100.00, 8500.00, 99, 10, 'Active', 'http://gazellesports.com/cdn/shop/products/1013A115_800_SR_RT_GLB-_1.jpg?v=1676321744'),
(19, 'RS003', 'Hoka Mach X 3', 3, 5694.00, 9490.00, 119, 10, 'Active', 'https://hoka.co.th/cdn/shop/files/1168724-BNNN-0_page2_20261001045045582.jpg?v=1790830291&width=1920'),
(20, 'RS004', 'New Balance SC Elite V5', 3, 5100.00, 8500.00, 86, 10, 'Active', 'http://www.rev.co.th/cdn/shop/files/MRCEL79H-0_page1.jpg?v=1768556141'),
(21, 'RS005', 'Nike Vaporfly 4', 3, 5100.00, 8500.00, 82, 10, 'Active', 'https://static.nike.com/a/images/t_PDP_1728_v1/f_auto,q_auto:eco,c_scale,w_300,u_9ddf04c7-2a9a-4d76-add1-d15af8f0263d,c_scale,fl_relative,w_1.0,h_1.0,fl_layer_apply/9e6d5ac5-4d79-490d-b26c-22704632227a/ZOOMX+VAPORFLY+NEXT%25+4.png'),
(22, 'H001', 'ADIDAS ADIZERO ADIOS PRO 4', 4, 5760.00, 8000.00, 99, 10, 'Active', 'https://assets.adidas.com/images/w_500,f_auto,q_auto/bfc25166a6114abf925951fce92f5c7a_9366/Adizero_Adios_Pro_4_JR1163_01_00_standard.jpg'),
(23, 'H002', 'Asics METASPEED EDGE PARIS', 4, 5100.00, 8700.00, 119, 10, 'Active', 'https://bananarun.com/media/catalog/product/1/0/1013a124.401_asics_unisex_metaspeed_edge_paris_light_blue_black_4_.jpg?w=1200'),
(24, 'H003', 'Hoka CIELO X1 2.0', 4, 5694.00, 9900.00, 99, 10, 'Active', 'https://hoka.co.th/cdn/shop/files/hoka-cielo-x1-20-rev-online-3193157_9d93143a-1c66-4687-9660-e3fd04c9ca62.jpg?v=1762791962&width=1920'),
(25, 'H004', 'New Balance FuelCell SC Elite V5', 4, 5100.00, 8500.00, 99, 10, 'Active', 'https://down-th.img.susercontent.com/file/th-11134207-81ztn-mfmgrr6rf4lm59'),
(26, 'H005', 'Nike Alphafly 3', 4, 5100.00, 9400.00, 89, 10, 'Active', 'https://static.nike.com/a/images/t_PDP_1728_v1/f_auto,q_auto:eco,u_9ddf04c7-2a9a-4d76-add1-d15af8f0263d,c_scale,fl_relative,w_1.0,h_1.0,fl_layer_apply/e63f35af-05d8-4672-a011-4771af288bbe/AIR+ZOOM+ALPHAFLY+NEXT%25+3.png'),
(27, 'RA001', 'Fitletic Ultimate II Running Belt', 5, 780.00, 1300.00, 99, 10, 'Active', 'https://bananarun.com/media/catalog/product/n/0/n04-02_fitletic_ultimate_ii_running_pouch_with_gels_red-1.jpg?w=1200'),
(28, 'RA002', 'Performance Sock – Low Cut', 5, 234.00, 390.00, 119, 10, 'Active', 'https://bananarun.com/media/catalog/product/l/o/lowcut_black_01.png?w=800&q=80'),
(29, 'RA003', 'RNRN Eye Scope', 5, 594.00, 990.00, 99, 10, 'Active', 'https://image.makewebeasy.net/makeweb/m_1000x0/EUoLdj7oQ/rnrn/Minimal_Paper_Coming_Soon_Instagram_Post_2026_11_07T111941_096_1.png?v=202405291424'),
(30, 'RA004', 'SHOKZ OPEN RUN', 5, 2760.00, 4600.00, 114, 10, 'Active', 'https://th.shokz.com/cdn/shop/files/OpenRun-_Type-_C-Black.webp?v=1774358054&width=700'),
(31, 'RA005', 'Spenco Total Support Max', 5, 870.00, 1450.00, 89, 10, 'Active', 'http://spenco.com/cdn/shop/files/SPEN_4621001-4621007_Total_Support_Max_Insole_Align_UNI_260227_MV.jpg?v=1776796802');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `material_id` (`material_id`),
  ADD KEY `type_id` (`type_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `product_types` (`type_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;