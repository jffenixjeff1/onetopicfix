<?php

require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/local/onetopicfix/classes/manager.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

$action          = optional_param('action', '', PARAM_ALPHA);
$formatfrom      = optional_param('formatfrom', '', PARAM_ALPHANUMEXT);
$formatto        = optional_param('formatto', '', PARAM_ALPHANUMEXT);
$tabsview        = optional_param('tabsview', -1, PARAM_INT);
$section0display = optional_param('section0display', -1, PARAM_INT);
$searchnrc       = optional_param('searchnrc', '', PARAM_RAW_TRIMMED);
$term            = trim(optional_param('term', '', PARAM_RAW_TRIMMED));
$scale           = strtoupper(trim(optional_param('scale', '', PARAM_RAW_TRIMMED)));
$showchanged     = optional_param('showchanged', 0, PARAM_INT);
$page            = optional_param('page', 0, PARAM_INT);
$selectedcourses = optional_param_array('selectedcourses', [], PARAM_INT);

$url = new moodle_url('/local/onetopicfix/index.php');

$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_title(get_string('pluginname', 'local_onetopicfix'));
$PAGE->set_heading(get_string('pluginname', 'local_onetopicfix'));

if (!empty($action)) {
    require_sesskey();

    if (($action === 'loadcourses' || $action === 'resetchanged') && (empty($term) || empty($scale))) {
        redirect(
            new moodle_url($url, ['showchanged' => $showchanged, 'searchnrc' => $searchnrc]),
            'Faltan campos obligatorios: Periodo y Scale.',
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }

    if ($action === 'cleartable') {
        \local_onetopicfix\manager::clear_control_table();
        redirect(
            new moodle_url($url),
            get_string('tablecleared', 'local_onetopicfix')
        );
    }

    if ($action === 'loadcourses') {
        \local_onetopicfix\manager::load_courses_control_table($term, $scale);
        redirect(
            new moodle_url($url, [
                'term' => $term,
                'scale' => $scale,
                'showchanged' => 0
            ]),
            get_string('coursesloaded', 'local_onetopicfix')
        );
    }

    if ($action === 'resetchanged') {
        \local_onetopicfix\manager::reset_changed_flags($term, $scale);
        redirect(
            new moodle_url($url, [
                'term' => $term,
                'scale' => $scale,
                'showchanged' => 0
            ]),
            get_string('changedresetok', 'local_onetopicfix')
        );
    }

    if ($action === 'applyselected') {
        if (empty($term) || empty($scale)) {
            redirect(
                new moodle_url($url, [
                    'showchanged' => $showchanged,
                    'searchnrc' => $searchnrc,
                    'page' => $page
                ]),
                'Faltan campos obligatorios: Periodo y Scale.',
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }

        if (empty($formatfrom) || empty($formatto)) {
            redirect(
                new moodle_url($url, [
                    'term' => $term,
                    'scale' => $scale,
                    'searchnrc' => $searchnrc,
                    'showchanged' => $showchanged,
                    'page' => $page
                ]),
                'Debe seleccionar ambos formatos.',
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }

        if ($formatfrom === $formatto && $formatfrom !== 'onetopic') {
            redirect(
                new moodle_url($url, [
                    'term' => $term,
                    'scale' => $scale,
                    'searchnrc' => $searchnrc,
                    'showchanged' => $showchanged,
                    'page' => $page
                ]),
                'Los formatos no deben ser iguales.',
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }

        if (empty($selectedcourses)) {
            redirect(
                new moodle_url($url, [
                    'term' => $term,
                    'scale' => $scale,
                    'searchnrc' => $searchnrc,
                    'showchanged' => $showchanged,
                    'page' => $page
                ]),
                get_string('nocoursesselected', 'local_onetopicfix'),
                null,
                \core\output\notification::NOTIFY_WARNING
            );
        }

        \local_onetopicfix\manager::apply_to_selected_courses(
            $selectedcourses,
            $formatfrom,
            $formatto,
            $tabsview,
            $section0display
        );

        redirect(
            new moodle_url($url, [
                'term' => $term,
                'scale' => $scale,
                'searchnrc' => $searchnrc,
                'showchanged' => $showchanged,
                'page' => 0
            ]),
            get_string('processingdone', 'local_onetopicfix')
        );
    }
}

$perpage = 50;
$total = 0;
$records = [];

if (!empty($term) && !empty($scale)) {
    $total = \local_onetopicfix\manager::count_control_courses($term, $scale, $searchnrc, $showchanged);
    $records = \local_onetopicfix\manager::get_control_courses($term, $scale, $searchnrc, $showchanged, $page, $perpage);
}

$formats = core_component::get_plugin_list('format');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('heading', 'local_onetopicfix'));

// Filtros superiores.
echo html_writer::start_div('', [
    'style' => 'display:flex; gap:20px; align-items:flex-end; flex-wrap:wrap; margin-bottom:15px;'
]);

echo html_writer::start_tag('form', [
    'method' => 'post',
    'style' => 'display:flex; gap:20px; align-items:flex-end; flex-wrap:wrap; margin:0;'
]);

echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'loadcourses']);

echo html_writer::start_div();
echo html_writer::tag('div', get_string('term', 'local_onetopicfix'));
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'term',
    'value' => s($term),
    'placeholder' => get_string('termplaceholder', 'local_onetopicfix'),
    'required' => 'required'
]);
echo html_writer::end_div();

echo html_writer::start_div();
echo html_writer::tag('div', get_string('scale', 'local_onetopicfix'));
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'scale',
    'value' => s($scale),
    'placeholder' => get_string('scaleplaceholder', 'local_onetopicfix'),
    'required' => 'required'
]);
echo html_writer::end_div();

echo html_writer::start_tag('div', ['style' => 'display:flex; gap:10px; align-items:flex-end;']);
echo html_writer::tag('button', get_string('loadcourses', 'local_onetopicfix'), [
    'type' => 'submit',
    'class' => 'btn btn-secondary'
]);
echo html_writer::end_tag('div');

echo html_writer::end_tag('form');
echo html_writer::end_div();

// Botones secundarios.
echo html_writer::start_div('mb-3', [
    'style' => 'display:flex; gap:10px; flex-wrap:wrap; align-items:center;'
]);

echo html_writer::start_tag('form', [
    'method' => 'post',
    'style' => 'display:inline-block; margin:0;'
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'resetchanged']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'term', 'value' => s($term)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scale', 'value' => s($scale)]);
echo html_writer::tag('button', get_string('resetchanged', 'local_onetopicfix'), [
    'type' => 'submit',
    'class' => 'btn btn-warning'
]);
echo html_writer::end_tag('form');

echo html_writer::start_tag('form', [
    'method' => 'post',
    'style' => 'display:inline-block; margin:0;'
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'cleartable']);
echo html_writer::tag('button', get_string('cleartable', 'local_onetopicfix'), [
    'type' => 'submit',
    'class' => 'btn btn-danger',
    'onclick' => "return confirm('¿Seguro que deseas vaciar la tabla de control?');"
]);
echo html_writer::end_tag('form');

echo html_writer::link(
    new moodle_url($url, [
        'term' => $term,
        'scale' => $scale,
        'searchnrc' => $searchnrc,
        'showchanged' => 0
    ]),
    get_string('showpending', 'local_onetopicfix'),
    ['class' => 'btn btn-light']
);

echo html_writer::link(
    new moodle_url($url, [
        'term' => $term,
        'scale' => $scale,
        'searchnrc' => $searchnrc,
        'showchanged' => 1
    ]),
    get_string('showchanged', 'local_onetopicfix'),
    ['class' => 'btn btn-info']
);

echo html_writer::end_div();

// Buscador NRC.
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'mb-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'term', 'value' => s($term)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scale', 'value' => s($scale)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'showchanged', 'value' => $showchanged]);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'searchnrc',
    'value' => s($searchnrc),
    'placeholder' => get_string('searchnrc', 'local_onetopicfix')
]);
echo ' ';
echo html_writer::tag('button', get_string('search', 'local_onetopicfix'), [
    'type' => 'submit',
    'class' => 'btn btn-primary'
]);
echo ' ';
echo html_writer::link(
    new moodle_url($url, [
        'term' => $term,
        'scale' => $scale,
        'showchanged' => $showchanged
    ]),
    get_string('clearsearch', 'local_onetopicfix'),
    ['class' => 'btn btn-light']
);
echo html_writer::end_tag('form');

// Form principal.
echo html_writer::start_tag('form', ['method' => 'post']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'applyselected']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'term', 'value' => s($term)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scale', 'value' => s($scale)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'searchnrc', 'value' => s($searchnrc)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'showchanged', 'value' => $showchanged]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'page', 'value' => $page]);

echo html_writer::tag('p', get_string('formatfrom', 'local_onetopicfix'));
echo html_writer::start_tag('select', ['name' => 'formatfrom']);
foreach ($formats as $name => $path) {
    $attrs = ['value' => $name];
    if ($formatfrom === $name) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', $name, $attrs);
}
echo html_writer::end_tag('select');

echo html_writer::tag('p', get_string('formatto', 'local_onetopicfix'));
echo html_writer::start_tag('select', ['name' => 'formatto']);
foreach ($formats as $name => $path) {
    $attrs = ['value' => $name];
    if ($formatto === $name) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', $name, $attrs);
}
echo html_writer::end_tag('select');

echo html_writer::tag('p', get_string('tabsview', 'local_onetopicfix'));
echo html_writer::start_tag('select', ['name' => 'tabsview']);
echo html_writer::tag('option', get_string('tabsview_ignore', 'local_onetopicfix'), ['value' => -1, 'selected' => ($tabsview === -1 ? 'selected' : null)]);
echo html_writer::tag('option', get_string('tabsview_0', 'local_onetopicfix'), ['value' => 0, 'selected' => ($tabsview === 0 ? 'selected' : null)]);
echo html_writer::tag('option', get_string('tabsview_1', 'local_onetopicfix'), ['value' => 1, 'selected' => ($tabsview === 1 ? 'selected' : null)]);
echo html_writer::end_tag('select');

echo html_writer::tag('p', get_string('section0display', 'local_onetopicfix'));
echo html_writer::start_tag('select', ['name' => 'section0display']);
echo html_writer::tag('option', get_string('section0display_ignore', 'local_onetopicfix'), ['value' => -1, 'selected' => ($section0display === -1 ? 'selected' : null)]);
echo html_writer::tag('option', get_string('section0display_0', 'local_onetopicfix'), ['value' => 0, 'selected' => ($section0display === 0 ? 'selected' : null)]);
echo html_writer::tag('option', get_string('section0display_1', 'local_onetopicfix'), ['value' => 1, 'selected' => ($section0display === 1 ? 'selected' : null)]);
echo html_writer::tag('option', get_string('section0display_2', 'local_onetopicfix'), ['value' => 2, 'selected' => ($section0display === 2 ? 'selected' : null)]);
echo html_writer::end_tag('select');

$selectall = html_writer::checkbox(
    'selectallpage',
    1,
    false,
    get_string('selectallpage', 'local_onetopicfix'),
    ['id' => 'selectallpage']
);

$table = new html_table();
$table->head = [
    $selectall,
    get_string('courseid', 'local_onetopicfix'),
    get_string('nrc', 'local_onetopicfix'),
    get_string('coursename', 'local_onetopicfix'),
    get_string('changed', 'local_onetopicfix')
];
$table->data = [];

foreach ($records as $record) {
    $checkbox = html_writer::checkbox('selectedcourses[]', $record->courseid, false, '', [
        'class' => 'coursecheckbox'
    ]);
    $changed = $record->changed ? get_string('changed_yes', 'local_onetopicfix') : get_string('changed_no', 'local_onetopicfix');

    $table->data[] = [
        $checkbox,
        $record->courseid,
        s($record->nrc),
        s($record->coursename),
        $changed
    ];
}

echo html_writer::table($table);

echo html_writer::tag(
    'p',
    html_writer::tag('button', get_string('applyselected', 'local_onetopicfix'), [
        'type' => 'submit',
        'class' => 'btn btn-success'
    ])
);

echo html_writer::end_tag('form');

echo $OUTPUT->paging_bar(
    $total,
    $page,
    $perpage,
    new moodle_url($url, [
        'term' => $term,
        'scale' => $scale,
        'searchnrc' => $searchnrc,
        'showchanged' => $showchanged
    ])
);

echo html_writer::script("
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectallpage');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.coursecheckbox').forEach(function(cb) {
                cb.checked = selectAll.checked;
            });
        });
    }
});
");

echo $OUTPUT->footer();