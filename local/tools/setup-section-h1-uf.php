<?php
/**
 * Создаёт UF_H1 у разделов каталога (IBLOCK 21): подменный H1.
 * Если поле заполнено — на странице категории выводится оно,
 * иначе остаётся стандартный заголовок из шаблона.
 *
 * Запуск из корня сайта:
 *   php -d short_open_tag=On local/tools/setup-section-h1-uf.php
 */
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 2);
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_NO_ACCELERATOR_RESET', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!CModule::IncludeModule('iblock'))
{
	fwrite(STDERR, "iblock module missing\n");
	exit(1);
}

$iblockId = 21;
$entityId = 'IBLOCK_' . $iblockId . '_SECTION';

$existing = CUserTypeEntity::GetList([], [
	'ENTITY_ID' => $entityId,
	'FIELD_NAME' => 'UF_H1',
])->Fetch();

if ($existing)
{
	echo "UF exists: UF_H1 (#{$existing['ID']})\n";
	exit(0);
}

$ob = new CUserTypeEntity();
$id = (int)$ob->Add([
	'ENTITY_ID' => $entityId,
	'FIELD_NAME' => 'UF_H1',
	'USER_TYPE_ID' => 'string',
	'XML_ID' => 'UF_H1',
	'SORT' => 100,
	'MULTIPLE' => 'N',
	'MANDATORY' => 'N',
	'SHOW_FILTER' => 'N',
	'SHOW_IN_LIST' => 'Y',
	'EDIT_IN_LIST' => 'Y',
	'IS_SEARCHABLE' => 'N',
	'SETTINGS' => [
		'SIZE' => 80,
		'ROWS' => 1,
		'REGEXP' => '',
		'MIN_LENGTH' => 0,
		'MAX_LENGTH' => 255,
		'DEFAULT_VALUE' => '',
	],
	'EDIT_FORM_LABEL' => [
		'ru' => 'Подменный H1',
		'en' => 'Custom H1',
	],
	'LIST_COLUMN_LABEL' => [
		'ru' => 'Подменный H1',
		'en' => 'Custom H1',
	],
	'LIST_FILTER_LABEL' => [
		'ru' => 'Подменный H1',
		'en' => 'Custom H1',
	],
	'HELP_MESSAGE' => [
		'ru' => 'Если заполнено — выводится вместо стандартного заголовка категории',
		'en' => 'If filled, replaces the default category heading',
	],
]);

if ($id <= 0)
{
	global $APPLICATION;
	$err = $APPLICATION->GetException();
	fwrite(STDERR, 'Failed to add UF_H1: ' . ($err ? $err->GetString() : 'unknown') . "\n");
	exit(1);
}

echo "UF created: UF_H1 (#{$id})\n";
