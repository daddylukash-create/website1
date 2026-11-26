<?php
/**
 * «Записи» WordPress становятся разделом «Новости».
 */
defined( 'ABSPATH' ) || exit;

add_filter(
	'post_type_labels_post',
	function ( $labels ) {
		$labels->name               = 'Новости';
		$labels->singular_name      = 'Новость';
		$labels->menu_name          = 'Новости';
		$labels->name_admin_bar     = 'Новость';
		$labels->add_new            = 'Добавить';
		$labels->add_new_item       = 'Добавить новость';
		$labels->edit_item          = 'Редактировать новость';
		$labels->all_items          = 'Все новости';
		$labels->view_item          = 'Открыть новость';
		$labels->search_items       = 'Найти новость';
		$labels->not_found          = 'Новостей нет';
		$labels->not_found_in_trash = 'В корзине новостей нет';
		return $labels;
	}
);
