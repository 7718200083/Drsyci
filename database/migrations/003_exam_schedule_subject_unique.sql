USE university;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema=DATABASE() AND table_name='exam_schedules'
     AND index_name='exam_subject_schedule')=0,
  'ALTER TABLE exam_schedules ADD UNIQUE KEY exam_subject_schedule (exam_id,subject_id)',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
