<?php
use Carbon_Fields\Container;
use Carbon_Fields\Field;

function emy_anchors() {
	return array(
		'#top' => 'Первый экран', '#teens' => 'Подросткам', '#teens-dance' => 'Танцы / подросткам',
		'#teens-vocal' => 'Вокал / подросткам', '#teens-instruments' => 'Инструменты / подросткам',
		'#adults' => 'Взрослым', '#kids' => 'Детям', '#service' => 'Сервис', '#studio' => 'Видео студии',
		'#reviews' => 'Отзывы', '#signup' => 'Пробное занятие', '#mentors' => 'Наставники',
		'#rent' => 'Аренда', '#contacts' => 'Контакты',
	);
}

function emy_field_label( $key ) {
	$labels = array(
		'studio_name' => 'Название студии для ссылки на главную', 'rating_label' => 'Подпись рейтинга',
		'direction' => 'Направление в форме записи', 'directions' => 'Направления', 'services' => 'Услуги', 'target' => 'Куда ведёт кнопка',
		'gift_url' => 'Ссылка на покупку сертификата для шапки и подвала', 'title' => 'Заголовок',
		'eyebrow' => 'Надзаголовок', 'title_first' => 'Заголовок, первая строка', 'title_last' => 'Заголовок, вторая строка',
		'intro' => 'Описание, первая часть', 'intro_last' => 'Описание, вторая часть',
		'background' => 'Фоновое изображение', 'still' => 'Статичная композиция', 'cards' => 'Карточки',
		'text' => 'Текст', 'label' => 'Подпись', 'image' => 'Фотография', 'poster' => 'Обложка видео',
		'video' => 'Видеоролик (MP4)', 'slides' => 'Кадры галереи', 'caption' => 'Подпись кадра',
		'offers' => 'Предложения', 'prices' => 'Тарифы', 'amount' => 'Стоимость', 'button' => 'Текст кнопки',
		'action' => 'Действие кнопки', 'booking_url' => 'Публичная ссылка YCLIENTS (HTTPS)',
		'subtitle' => 'Подзаголовок', 'points' => 'Преимущества', 'rating' => 'Оценка из пяти',
		'count' => 'Количество оценок', 'rating_url' => 'Ссылка на отзывы Яндекса', 'mobile_image' => 'Фото для телефона',
		'name' => 'Имя', 'role' => 'Должность', 'reply' => 'Срок ответа', 'direction_label' => 'Подпись выбора направления',
		'ages' => 'Возрастные группы', 'age_label' => 'Подпись выбора возраста', 'phone_label' => 'Подпись телефона',
		'consent' => 'Общий текст согласия', 'note' => 'Пояснение', 'halls' => 'Залы', 'price' => 'Цена',
		'unit' => 'Единица времени', 'map_url' => 'Ссылка на карту', 'metro' => 'Как добраться',
		'address_label' => 'Подпись адреса', 'address' => 'Адрес', 'hours_label' => 'Подпись режима работы',
		'hours' => 'Часы работы', 'phone' => 'Телефон', 'max_url' => 'Ссылка MAX', 'telegram_url' => 'Ссылка Telegram',
		'whatsapp_url' => 'Ссылка WhatsApp', 'badge' => 'Плашка со сроком ответа', 'rent_label' => 'Подпись ссылки на аренду',
		'rent_target' => 'Ссылка на аренду', 'gift_label' => 'Подпись ссылки на сертификат',
		'privacy_label' => 'Подпись ссылки на политику', 'credit' => 'Подпись разработчика',
		'trial_title' => 'Заголовок записи на пробное', 'booking_title' => 'Заголовок аренды', 'booking_submit' => 'Кнопка аренды',
		'close_label' => 'Подпись кнопки закрытия', 'success' => 'Сообщение об успехе', 'error' => 'Сообщение при ошибке',
	);
	return $labels[ $key ];
}

/**
 * Lists share the same row shape in the static prototype, seed and field editor.
 * Layout-bound lists keep their slot count. Signup options and tariffs can grow.
 */
function emy_content_field( $block, $key, $sample, $field_name ) {
	$label = emy_field_label( $key );
	if ( is_array( $sample ) ) {
		$field = Field::make( 'complex', $field_name, $label );
		$children = array();
		foreach ( $sample[0] as $name => $value ) {
			$children[] = emy_content_field( $block, $name, $value, $name );
		}
		$field->add_fields( $children )->set_collapsed( true );
		if ( isset( $sample[0]['title'] ) ) {
			$field->set_header_template( '<%- title %>' );
		}
		if ( 'signup' === $block ) {
			$field->set_min( 1 );
		} elseif ( 'prices' === $key ) {
			$field->set_min( 1 )->set_max( in_array( $block, array( 'adults', 'kids' ), true ) ? 2 : 1 );
		} else {
			$field->set_min( count( $sample ) )->set_max( count( $sample ) );
		}
		if ( 'slides' === $key ) {
			$field->set_help_text( 'Пять кадров слева направо. При открытии страницы виден третий, центральный кадр.' );
		}
		return $field;
	}
	if ( in_array( $key, array( 'image', 'mobile_image', 'poster', 'still', 'background' ), true ) ) {
		return Field::make( 'image', $field_name, $label )->set_value_type( 'id' );
	}
	if ( 'video' === $key ) {
		return Field::make( 'file', $field_name, $label )->set_type( 'video/mp4' )->set_value_type( 'id' );
	}
	if ( 'action' === $key ) {
		return Field::make( 'select', $field_name, $label )->set_options( array( 'callback' => 'Обратный звонок', 'online' => 'Онлайн-запись в YCLIENTS' ) );
	}
	if ( in_array( $key, array( 'target', 'rent_target' ), true ) ) {
		$options = emy_anchors();
		if ( 'header' === $block ) {
			$options['certificate'] = 'Подарочный сертификат';
		}
		return Field::make( 'select', $field_name, $label )->set_options( $options );
	}
	if ( str_ends_with( $key, '_url' ) ) {
		$field = Field::make( 'text', $field_name, $label )->set_attribute( 'type', 'url' );
		if ( 'booking_url' === $key ) {
			$field->set_conditional_logic( array( array( 'field' => 'action', 'value' => 'online' ) ) );
		}
		return $field;
	}
	if ( in_array( $key, array( 'rating', 'count' ), true ) ) {
		$field = Field::make( 'text', $field_name, $label )->set_attribute( 'type', 'number' )->set_attribute( 'min', '0' );
		return 'rating' === $key ? $field->set_attribute( 'max', '5' )->set_attribute( 'step', '0.1' ) : $field;
	}
	if ( in_array( $key, array( 'title', 'subtitle', 'caption', 'text', 'reply', 'consent', 'intro', 'note', 'metro' ), true ) ) {
		return Field::make( 'textarea', $field_name, $label )->set_rows( 2 );
	}
	return Field::make( 'text', $field_name, $label );
}

add_action( 'carbon_fields_register_fields', function () {
	$page_id = (int) get_option( 'page_on_front' );
	if ( ! $page_id ) {
		return;
	}
	$tabs = array(
		'header' => 'Шапка', 'hero' => 'Первый экран', 'teens' => 'Подросткам',
		'dance' => 'Танцы / подросткам', 'vocal' => 'Вокал / подросткам', 'instruments' => 'Инструменты / подросткам',
		'adults' => 'Взрослым', 'kids' => 'Детям', 'service' => 'Сервис', 'studio' => 'Видео студии',
		'reviews' => 'Отзывы и рейтинг', 'signup' => 'Пробное занятие', 'mentors' => 'Наставники',
		'rent' => 'Аренда залов', 'contacts' => 'Контакты и карта', 'consultation' => 'Консультация',
		'footer' => 'Подвал', 'dialog' => 'Окно заявки',
	);
	$container = Container::make( 'post_meta', 'Содержание лендинга' )->where( 'post_id', '=', $page_id );
	$initial = emy_initial_content();
	foreach ( $tabs as $block => $tab ) {
		$fields = array();
		foreach ( $initial[ $block ] as $key => $sample ) {
			$fields[] = emy_content_field( $block, $key, $sample, "emy_{$block}_{$key}" );
		}
		$container->add_tab( $tab, $fields );
	}
} );
