ALTER TABLE `hardcopy_borrow_documents`
  ADD COLUMN `returned_by_name` varchar(190) DEFAULT NULL AFTER `returned_location_id`,
  ADD COLUMN `return_confirmed_by` bigint(20) UNSIGNED DEFAULT NULL AFTER `returned_by_name`,
  ADD KEY `hardcopy_borrow_return_confirmer` (`return_confirmed_by`),
  ADD CONSTRAINT `hardcopy_borrow_return_confirmer_fk`
    FOREIGN KEY (`return_confirmed_by`) REFERENCES `users` (`id`);
