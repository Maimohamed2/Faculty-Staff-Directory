<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * BR5 database-level protection.
 * SQLite is used by the automated feature tests, so MySQL triggers are installed
 * only when the active database driver is MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared(<<<'SQL'
CREATE TRIGGER faculty_course_br5_before_insert
BEFORE INSERT ON faculty_course
FOR EACH ROW
BEGIN
    DECLARE faculty_university BIGINT;
    DECLARE course_university BIGINT;

    SELECT d.university_id INTO faculty_university
    FROM faculty f
    JOIN department d ON d.department_id = f.department_id
    WHERE f.faculty_id = NEW.faculty_id;

    SELECT university_id INTO course_university
    FROM course
    WHERE course_id = NEW.course_id;

    IF faculty_university IS NULL OR course_university IS NULL OR faculty_university <> course_university THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR5: Faculty and course must belong to the same university.';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER faculty_course_br5_before_update
BEFORE UPDATE ON faculty_course
FOR EACH ROW
BEGIN
    DECLARE faculty_university BIGINT;
    DECLARE course_university BIGINT;

    SELECT d.university_id INTO faculty_university
    FROM faculty f
    JOIN department d ON d.department_id = f.department_id
    WHERE f.faculty_id = NEW.faculty_id;

    SELECT university_id INTO course_university
    FROM course
    WHERE course_id = NEW.course_id;

    IF faculty_university IS NULL OR course_university IS NULL OR faculty_university <> course_university THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR5: Faculty and course must belong to the same university.';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER faculty_br5_before_update
BEFORE UPDATE ON faculty
FOR EACH ROW
BEGIN
    DECLARE new_university BIGINT;
    DECLARE mismatch_count BIGINT DEFAULT 0;

    IF NEW.department_id <> OLD.department_id THEN
        SELECT university_id INTO new_university
        FROM department
        WHERE department_id = NEW.department_id;

        SELECT COUNT(*) INTO mismatch_count
        FROM faculty_course fc
        JOIN course c ON c.course_id = fc.course_id
        WHERE fc.faculty_id = OLD.faculty_id
          AND c.university_id <> new_university;

        IF mismatch_count > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR5: Remove incompatible course links before changing faculty department.';
        END IF;
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER department_br5_before_update
BEFORE UPDATE ON department
FOR EACH ROW
BEGIN
    DECLARE mismatch_count BIGINT DEFAULT 0;

    IF NEW.university_id <> OLD.university_id THEN
        SELECT COUNT(*) INTO mismatch_count
        FROM faculty f
        JOIN faculty_course fc ON fc.faculty_id = f.faculty_id
        JOIN course c ON c.course_id = fc.course_id
        WHERE f.department_id = OLD.department_id
          AND c.university_id <> NEW.university_id;

        IF mismatch_count > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR5: Remove incompatible course links before moving this department.';
        END IF;
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER course_br5_before_update
BEFORE UPDATE ON course
FOR EACH ROW
BEGIN
    DECLARE mismatch_count BIGINT DEFAULT 0;

    IF NEW.university_id <> OLD.university_id THEN
        SELECT COUNT(*) INTO mismatch_count
        FROM faculty_course fc
        JOIN faculty f ON f.faculty_id = fc.faculty_id
        JOIN department d ON d.department_id = f.department_id
        WHERE fc.course_id = OLD.course_id
          AND d.university_id <> NEW.university_id;

        IF mismatch_count > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR5: Remove incompatible faculty links before moving this course.';
        END IF;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ([
            'course_br5_before_update',
            'department_br5_before_update',
            'faculty_br5_before_update',
            'faculty_course_br5_before_update',
            'faculty_course_br5_before_insert',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
