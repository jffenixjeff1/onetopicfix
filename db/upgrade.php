<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_onetopicfix_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // Crear la tabla si no existe (para instalaciones antiguas del plugin).
    if ($oldversion < 2026031704) {
        $table = new xmldb_table('local_onetopicfix_ctrl');

        if (!$dbman->table_exists($table)) {
            // Campos.
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('term', XMLDB_TYPE_CHAR, '20', null, null, null, null);
            $table->add_field('scale', XMLDB_TYPE_CHAR, '20', null, null, null, null);
            $table->add_field('nrc', XMLDB_TYPE_CHAR, '50', null, null, null, null);
            $table->add_field('coursename', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('changed', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            // Clave primaria.
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

            // Índices.
            $table->add_index('courseid_uix', XMLDB_INDEX_UNIQUE, ['courseid']);
            $table->add_index('term_ix', XMLDB_INDEX_NOTUNIQUE, ['term']);
            $table->add_index('scale_ix', XMLDB_INDEX_NOTUNIQUE, ['scale']);
            $table->add_index('nrc_ix', XMLDB_INDEX_NOTUNIQUE, ['nrc']);
            $table->add_index('changed_ix', XMLDB_INDEX_NOTUNIQUE, ['changed']);

            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026031704, 'local', 'onetopicfix');
    }

    if ($oldversion < 2026031705) {
        $table = new xmldb_table('local_onetopicfix_ctrl');

        if ($dbman->table_exists($table)) {
            $field = new xmldb_field('term', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'courseid');

            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $index = new xmldb_index('term_ix', XMLDB_INDEX_NOTUNIQUE, ['term']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }

        upgrade_plugin_savepoint(true, 2026031705, 'local', 'onetopicfix');
    }

    if ($oldversion < 2026031706) {
        $table = new xmldb_table('local_onetopicfix_ctrl');

        if ($dbman->table_exists($table)) {
            $field = new xmldb_field('scale', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'term');

            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $index = new xmldb_index('scale_ix', XMLDB_INDEX_NOTUNIQUE, ['scale']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }

        upgrade_plugin_savepoint(true, 2026031706, 'local', 'onetopicfix');
    }


    if ($oldversion < 2026060401) {

        $table = new xmldb_table('local_onetopicfix_ctrl');

        if ($dbman->table_exists($table)) {

            // Índice actual sobre el campo nrc.
            $index = new xmldb_index(
                'nrc_ix',
                XMLDB_INDEX_NOTUNIQUE,
                ['nrc']
            );

            // 1. Eliminar temporalmente el índice para poder modificar la columna.
            if ($dbman->index_exists($table, $index)) {
                $dbman->drop_index($table, $index);
            }

            // 2. Cambiar la longitud de nrc de 50 a 100.
            $field = new xmldb_field(
                'nrc',
                XMLDB_TYPE_CHAR,
                '100',
                null,
                null,
                null,
                null,
                'scale'
            );

            if ($dbman->field_exists($table, $field)) {
                $dbman->change_field_precision($table, $field);
            }

            // 3. Volver a crear el índice sobre nrc.
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }

        upgrade_plugin_savepoint(true, 2026060401, 'local', 'onetopicfix');
    }


    return true;
}