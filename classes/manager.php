<?php

namespace local_onetopicfix;

defined('MOODLE_INTERNAL') || die();

class manager {

    public static function clear_control_table(): void {
        global $DB;
        $DB->delete_records('local_onetopicfix_ctrl');
    }

    public static function load_courses_control_table(string $term, string $scale): void {
        global $DB;

        $now = time();

        $sql = "
            SELECT DISTINCT
                   c.id AS courseid,
                   c.fullname AS coursename,
                   nrcd.value AS nrc,
                   periodod.value AS term,
                   scaled.value AS scale
              FROM {course} c
              JOIN {customfield_data} nrcd
                ON nrcd.instanceid = c.id
              JOIN {customfield_field} nrcf
                ON nrcf.id = nrcd.fieldid
               AND nrcf.shortname = 'nrc'
              JOIN {customfield_data} periodod
                ON periodod.instanceid = c.id
              JOIN {customfield_field} periodof
                ON periodof.id = periodod.fieldid
               AND periodof.shortname = 'periodo'
              JOIN {customfield_data} scaled
                ON scaled.instanceid = c.id
              JOIN {customfield_field} scalef
                ON scalef.id = scaled.fieldid
               AND scalef.shortname = 'scale'
             WHERE TRIM(periodod.value) = ?
               AND TRIM(scaled.value) = ?
               AND EXISTS (
                    SELECT 1
                      FROM {context} ctx
                      JOIN {role_assignments} ra ON ra.contextid = ctx.id
                      JOIN {role} r ON r.id = ra.roleid
                     WHERE ctx.contextlevel = 50
                       AND ctx.instanceid = c.id
                       AND r.shortname = 'editingteacher'
             )
               AND EXISTS (
                    SELECT 1
                      FROM {context} ctx
                      JOIN {role_assignments} ra ON ra.contextid = ctx.id
                      JOIN {role} r ON r.id = ra.roleid
                     WHERE ctx.contextlevel = 50
                       AND ctx.instanceid = c.id
                       AND r.shortname = 'student'
             )
             ORDER BY c.id
        ";

        $records = $DB->get_records_sql($sql, [$term, $scale]);

        foreach ($records as $record) {
            $existing = $DB->get_record('local_onetopicfix_ctrl', [
                'courseid' => $record->courseid
            ]);

            if ($existing) {
                $existing->nrc = $record->nrc;
                $existing->term = $record->term;
                $existing->scale = $record->scale;
                $existing->coursename = $record->coursename;
                $existing->timemodified = $now;
                $DB->update_record('local_onetopicfix_ctrl', $existing);
            } else {
                $insert = new \stdClass();
                $insert->courseid = $record->courseid;
                $insert->nrc = $record->nrc;
                $insert->term = $record->term;
                $insert->scale = $record->scale;
                $insert->coursename = $record->coursename;
                $insert->changed = 0;
                $insert->timecreated = $now;
                $insert->timemodified = $now;
                $DB->insert_record('local_onetopicfix_ctrl', $insert);
            }
        }
    }

    public static function reset_changed_flags(string $term, string $scale): void {
        global $DB;

        $DB->execute(
            "UPDATE {local_onetopicfix_ctrl}
                SET changed = 0,
                    timemodified = ?
              WHERE term = ?
                AND scale = ?",
            [time(), $term, $scale]
        );
    }

    public static function count_control_courses(string $term, string $scale, string $search = '', int $showchanged = 0): int {
        global $DB;

        if (trim($term) === '' || trim($scale) === '') {
            return 0;
        }

        $params = [
            'term' => $term,
            'scale' => $scale,
            'changed' => $showchanged
        ];

        $where = "WHERE term = :term AND scale = :scale AND changed = :changed";

        if (trim($search) !== '') {
            $where .= " AND " . $DB->sql_like('nrc', ':search', false);
            $params['search'] = '%' . trim($search) . '%';
        }

        return (int)$DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {local_onetopicfix_ctrl}
                    $where",
            $params
        );
    }

    public static function get_control_courses(string $term, string $scale, string $search = '', int $showchanged = 0, int $page = 0, int $perpage = 50): array {
        global $DB;

        if (trim($term) === '' || trim($scale) === '') {
            return [];
        }

        $params = [
            'term' => $term,
            'scale' => $scale,
            'changed' => $showchanged
        ];

        $where = "WHERE term = :term AND scale = :scale AND changed = :changed";

        if (trim($search) !== '') {
            $where .= " AND " . $DB->sql_like('nrc', ':search', false);
            $params['search'] = '%' . trim($search) . '%';
        }

        $sql = "SELECT *
                  FROM {local_onetopicfix_ctrl}
                       $where
              ORDER BY nrc ASC, courseid ASC";

        return $DB->get_records_sql($sql, $params, $page * $perpage, $perpage);
    }

    public static function apply_to_selected_courses(
        array $courseids,
        string $formatfrom,
        string $formatto,
        int $tabsview,
        int $section0display
    ): void {
        global $DB;

        if (empty($courseids)) {
            return;
        }

        list($insql, $params) = $DB->get_in_or_equal($courseids, SQL_PARAMS_QM);
        $courses = $DB->get_records_sql("SELECT * FROM {course} WHERE id $insql", $params);

        foreach ($courses as $course) {
            if (!empty($formatfrom) && $course->format !== $formatfrom) {
                continue;
            }

            self::process_course_change($course, $formatto, $tabsview, $section0display);

            $ctrl = $DB->get_record('local_onetopicfix_ctrl', ['courseid' => $course->id]);
            if ($ctrl) {
                $ctrl->changed = 1;
                $ctrl->timemodified = time();
                $DB->update_record('local_onetopicfix_ctrl', $ctrl);
            }
        }
    }

    private static function process_course_change(
        \stdClass $course,
        string $formatto,
        int $tabsview,
        int $section0display
    ): void {
        global $DB;

        $course->format = $formatto;
        $DB->update_record('course', $course);

        if ($formatto === 'onetopic' && in_array($tabsview, [0, 1], true)) {
            self::save_format_option($course->id, 'onetopic', 'tabsview', $tabsview);
        }

        if ($formatto === 'onetopic' && in_array($section0display, [0, 1, 2], true)) {
            self::save_format_option($course->id, 'onetopic', 'coursedisplay', $section0display);

            if ($section0display === 2) {
                self::set_section_zero_visibility($course->id, 0);
            } else {
                self::set_section_zero_visibility($course->id, 1);
            }
        }

        rebuild_course_cache($course->id, true);
    }

    private static function save_format_option(int $courseid, string $format, string $name, int $value): void {
        global $DB;

        $existing = $DB->get_record('course_format_options', [
            'courseid' => $courseid,
            'format' => $format,
            'sectionid' => 0,
            'name' => $name
        ]);

        if (!$existing) {
            $record = new \stdClass();
            $record->courseid = $courseid;
            $record->format = $format;
            $record->sectionid = 0;
            $record->name = $name;
            $record->value = $value;
            $DB->insert_record('course_format_options', $record);
        } else {
            $existing->value = $value;
            $DB->update_record('course_format_options', $existing);
        }
    }

    private static function set_section_zero_visibility(int $courseid, int $visible): void {
        global $DB;

        $section = $DB->get_record('course_sections', [
            'course' => $courseid,
            'section' => 0
        ]);

        if ($section) {
            $section->visible = $visible;
            $DB->update_record('course_sections', $section);
        }
    }
}