-- Hanya untuk database lama yang tabel users-nya belum memiliki primary key.
-- Impor sekali. Pastikan tidak ada id atau username ganda sebelum menjalankan.
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);
