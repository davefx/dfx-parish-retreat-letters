<?php
/**
 * Seeds the screenshot environment with a believable parish: one retreat being prepared, one
 * that has just ended and one further ahead, with attendants, letters, prints, a contact log and
 * a team with each of the plugin's profiles. Run inside wp-env:
 *
 *   npx @wordpress/env run cli wp eval-file wp-content/plugins/dfx-parish-retreat-letters/docs/manual/env/seed.php en
 *
 * Idempotent: the retreats it made last time are deleted with everything in them (the plugin's
 * own delete) and made again; users are found by login and renamed in place. The language
 * argument (en or es) picks the language of the parish's own content, so a Spanish manual shows
 * a Spanish parish. Every name, phone and address is made up.
 *
 * Prints the ids the screenshot script needs as JSON on the last line.
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 'Run through WP-CLI.' );
}

$lang = isset( $args[0] ) && 'es' === $args[0] ? 'es' : 'en';
$GLOBALS['dfx_manual_lang'] = $lang; // eval-file runs inside a function: make it reachable.

/** Pick the English or the Spanish text. */
function dfx_manual_t( $en, $es ) {
	return 'es' === $GLOBALS['dfx_manual_lang'] ? $es : $en;
}

global $wpdb;
$db = DFXPRL_Database::get_instance();

/* ---------------------------------------------------------------- the team -- */

$team = array(
	// login => array( first name EN, last name EN, first name ES, last name ES )
	'admin'  => array( 'Helen', 'Walsh', 'Carmen', 'Ruiz Soler' ),
	'maria'  => array( 'Margaret', 'Brennan', 'María', 'Jiménez Vela' ),
	'jose'   => array( 'Joseph', 'Carter', 'José', 'Navarro Gil' ),
	'lucia'  => array( 'Lucy', 'Morgan', 'Lucía', 'Herrero Paz' ),
	'tomas'  => array( 'Thomas', 'Fry', 'Tomás', 'Aguilar Ríos' ),
);
$users = array();
foreach ( $team as $login => $n ) {
	$first = dfx_manual_t( $n[0], $n[2] );
	$last  = dfx_manual_t( $n[1], $n[3] );
	$user  = get_user_by( 'login', $login );
	$id    = $user ? $user->ID : wp_insert_user( array(
		'user_login' => $login,
		'user_pass'  => wp_generate_password( 24 ),
		'user_email' => $login . '@example.org',
		'role'       => 'admin' === $login ? 'administrator' : 'subscriber',
	) );
	wp_update_user( array(
		'ID'           => $id,
		'first_name'   => $first,
		'last_name'    => $last,
		'display_name' => $first . ' ' . $last,
		'nickname'     => $first,
	) );
	$users[ $login ] = (int) $id;
}

update_option( 'blogname', dfx_manual_t( 'St. Mary’s Parish', 'Parroquia de Santa María' ) );
update_option( 'blogdescription', '' );
// As a Spanish install of WordPress has it, so dates read «12 de marzo de 2027».
update_option( 'date_format', dfx_manual_t( 'F j, Y', 'j \\d\\e F \\d\\e Y' ) );

/* ------------------------------------------------ start again from scratch -- */

$retreat_model = new DFXPRL_Retreat();
foreach ( (array) get_option( 'dfx_manual_retreats', array() ) as $old ) {
	if ( $retreat_model->get( $old ) ) {
		$retreat_model->delete( $old );
	}
}
$permissions = DFXPRL_Permissions::get_instance();
$permissions->revoke_global_retreat_management( $users['tomas'] );

/* ------------------------------------------------------------- retreats -- */

$lent = $retreat_model->create( array(
	'name'                       => dfx_manual_t( 'Lenten Retreat 2027', 'Retiro de Cuaresma 2027' ),
	'location'                   => dfx_manual_t( 'St. Joseph Retreat House', 'Casa de Espiritualidad San José' ),
	'start_date'                 => '2027-03-12',
	'end_date'                   => '2027-03-14',
	'custom_message'             => dfx_manual_t(
		'<p>Thank you for writing! Your letter will be handed to him during the retreat, on Saturday evening. Write from the heart: tell him what he means to you. Please don’t mention the retreat to him beforehand.</p>',
		'<p>¡Gracias por escribir! Tu carta se le entregará durante el retiro, el sábado por la noche. Escribe con el corazón: cuéntale lo que significa para ti. Por favor, no le comentes nada del retiro antes.</p>'
	),
	'disclaimer_text'            => dfx_manual_t(
		'<p>St. Mary’s Parish keeps your letter encrypted and only prints it to hand it to the attendant. If you leave your email, we will only use it to contact you about this letter.</p>',
		'<p>La Parroquia de Santa María guarda tu carta cifrada y solo la imprime para entregársela al asistente. Si dejas tu email, solo lo usaremos para contactarte por esta carta.</p>'
	),
	'disclaimer_acceptance_text' => dfx_manual_t( 'I have read and accept how my letter will be handled', 'He leído y acepto cómo se tratará mi carta' ),
	'notes_enabled'              => 1,
	'internal_notes_enabled'     => 1,
	'multilingual_enabled'       => 1,
	'message_request_template'   => dfx_manual_t(
		"Hello [emergency_contact_name],\n\n[attendant_name] is coming to our [retreat_name] on [retreat_start_date]. During the retreat he will receive letters from the people who love him, and we would like yours to be among them.\n\nYou can write it here, and share the link with family and friends who would like to write too:\n[messages_url]\n\nPlease keep it a surprise. Thank you!",
		"Hola, [emergency_contact_name]:\n\n[attendant_name] viene a nuestro [retreat_name] el [retreat_start_date]. Durante el retiro recibirá cartas de las personas que le quieren, y nos gustaría que la tuya estuviera entre ellas.\n\nPuedes escribirla aquí, y pasar el enlace a familiares y amigos que también quieran escribir:\n[messages_url]\n\nPor favor, que sea una sorpresa. ¡Gracias!"
	),
	'return_email_subject'       => dfx_manual_t( 'Your letter to [attendant_name]', 'Tu carta para [attendant_name]' ),
	'return_email_template'      => '',
	'form_translations'          => array(
		dfx_manual_t( 'es_ES', 'en_US' ) => array(
			'custom_message' => dfx_manual_t(
				'<p>¡Gracias por escribir! Tu carta se le entregará durante el retiro, el sábado por la noche. Escribe con el corazón: cuéntale lo que significa para ti. Por favor, no le comentes nada del retiro antes.</p>',
				'<p>Thank you for writing! Your letter will be handed to him during the retreat, on Saturday evening. Write from the heart: tell him what he means to you. Please don’t mention the retreat to him beforehand.</p>'
			),
		),
	),
) );

$advent = $retreat_model->create( array(
	'name'       => dfx_manual_t( 'Advent Retreat 2026', 'Retiro de Adviento 2026' ),
	'location'   => dfx_manual_t( 'St. Joseph Retreat House', 'Casa de Espiritualidad San José' ),
	'start_date' => '2026-12-04',
	'end_date'   => '2026-12-06',
	'notes_enabled' => 1,
) );

$youth = $retreat_model->create( array(
	'name'       => dfx_manual_t( 'Confirmation Retreat 2027', 'Convivencia de Confirmación 2027' ),
	'location'   => dfx_manual_t( 'Hillside Youth Hostel', 'Albergue Juvenil La Ladera' ),
	'start_date' => '2027-05-07',
	'end_date'   => '2027-05-09',
) );

update_option( 'dfx_manual_retreats', array( $lent, $advent, $youth ) );

/* ----------------------------------------------------------- permissions -- */

$admin_id = $users['admin'];
wp_set_current_user( $admin_id );
$permissions->grant_permission( $users['maria'], $lent, 'manager', $admin_id );
$permissions->grant_permission( $users['jose'], $lent, 'message_manager', $admin_id );
$permissions->grant_permission( $users['lucia'], $lent, 'read_only', $users['maria'] );
$permissions->grant_permission( $users['maria'], $advent, 'manager', $admin_id );
$permissions->grant_permission( $users['maria'], $youth, 'manager', $admin_id );
$permissions->grant_global_retreat_management( $users['tomas'] );

/* -------------------------------------------------------- custom fields -- */

$fields_model = new DFXPRL_Custom_Field();
$fields_model->save_definitions( $lent, array(
	array(
		'name' => dfx_manual_t( 'T-shirt size', 'Talla de camiseta' ), 'slug' => 'tshirt', 'field_type' => 'select',
		'options' => "S\nM\nL\nXL", 'show_in_list' => 1, 'sortable' => 1,
		'view_permission' => 'message_manager', 'edit_permission' => 'manager', 'importable' => 1, 'exportable' => 1,
	),
	array(
		'name' => dfx_manual_t( 'Needs a lift', 'Necesita transporte' ), 'slug' => 'lift', 'field_type' => 'checkbox',
		'show_in_list' => 1, 'sortable' => 1,
		'view_permission' => 'message_manager', 'edit_permission' => 'message_manager', 'importable' => 1, 'exportable' => 1,
	),
	array(
		'name' => dfx_manual_t( 'Diet and allergies', 'Dieta y alergias' ), 'slug' => 'diet', 'field_type' => 'textarea',
		'show_in_list' => 0,
		'view_permission' => 'manager', 'edit_permission' => 'manager', 'importable' => 1, 'exportable' => 0,
	),
) );
$fields = array();
foreach ( $fields_model->get_by_retreat( $lent ) as $field ) {
	$fields[ $field->slug ] = (int) $field->id;
}

/* ------------------------------------------------------------ attendants -- */

$attendant_model = new DFXPRL_Attendant();

/**
 * One attendant per row: name EN, surnames EN, name ES, surnames ES, born, contact (EN|ES),
 * contact relationship (EN|ES), invited by (EN|ES), t-shirt, lift, physical letters.
 */
$people = array(
	'thomas'  => array( 'Thomas', 'Reid', 'Javier', 'Morales Ortega', '1979-04-02', 'Sarah Reid|Elena Ortega Díaz', 'Wife|Esposa', 'Peter Collins|Pablo Serrano', 'L', 0, 2 ),
	'peter'   => array( 'Peter', 'Collins', 'Pablo', 'Serrano Gil', '1985-09-17', 'Anne Collins|Ana Gil Fuentes', 'Mother|Madre', 'Fr. Michael|Padre Miguel', 'M', 1, 0 ),
	'daniel'  => array( 'Daniel', 'Hughes', 'Luis', 'Castro Vidal', '1990-01-28', 'Rachel Hughes|Raquel Vidal Mora', 'Sister|Hermana', '', 'XL', 0, 1 ),
	'michael' => array( 'Michael', 'O’Brien', 'Miguel Ángel', 'Romero Sanz', '1968-11-03', 'Kate O’Brien|Pilar Sanz Ibáñez', 'Wife|Esposa', 'Andrew Fletcher|Andrés Molina', 'L', 1, 0 ),
	'andrew'  => array( 'Andrew', 'Fletcher', 'Andrés', 'Molina Rubio', '1982-06-21', 'Laura Fletcher|Laura Rubio Pardo', 'Wife|Esposa', '', 'M', 0, 0 ),
	'james'   => array( 'James', 'Whitaker', 'Jaime', 'Ortiz Delgado', '1995-03-14', 'Mary Whitaker|Rosa Delgado Peña', 'Mother|Madre', 'Daniel Hughes|Luis Castro', 'S', 0, 3 ),
	'robert'  => array( 'Robert', 'Doyle', 'Roberto', 'Méndez Cano', '1974-08-09', 'Clare Doyle|Clara Cano Benítez', 'Wife|Esposa', '', 'XL', 1, 0 ),
	'samuel'  => array( 'Samuel', 'Grant', 'Samuel', 'Iglesias Prieto', '1988-12-30', 'John Grant|Juan Iglesias Mora', 'Father|Padre', 'Thomas Reid|Javier Morales', 'L', 0, 0 ),
	'edward'  => array( 'Edward', 'Lynch', 'Eduardo', 'Lozano Núñez', '1971-02-11', 'Helen Lynch|Inés Núñez Rey', 'Wife|Esposa', '', 'M', 0, 1 ),
	'patrick' => array( 'Patrick', 'Moore', 'Ignacio', 'Reyes Campos', '1999-07-25', 'Joan Moore|Teresa Campos Gil', 'Mother|Madre', 'James Whitaker|Jaime Ortiz', 'S', 1, 0 ),
	'francis' => array( 'Francis', 'Webb', 'Francisco', 'Vega Soto', '1983-05-06', 'Alice Webb|Alicia Soto León', 'Wife|Esposa', '', 'L', 0, 0 ),
	'martin'  => array( 'Martin', 'Shaw', 'Martín', 'Cabrera Ruiz', '1976-10-19', 'Ruth Shaw|Marta Ruiz Ferrer', 'Sister|Hermana', '', 'M', 0, 0 ),
);

$ids = array();
$i   = 0;
foreach ( $people as $key => $p ) {
	$contact = explode( ' ', explode( '|', $p[5] )[ 'es' === $lang ? 1 : 0 ], 2 );
	$id = $attendant_model->create( array(
		'retreat_id'                     => $lent,
		'name'                           => dfx_manual_t( $p[0], $p[2] ),
		'surnames'                       => dfx_manual_t( $p[1], $p[3] ),
		'date_of_birth'                  => $p[4],
		'emergency_contact_name'         => $contact[0],
		'emergency_contact_surname'      => $contact[1] ?? '',
		'emergency_contact_phone'        => sprintf( dfx_manual_t( '555-01%02d', '600 000 %03d' ), 10 + $i ),
		'emergency_contact_email'        => strtolower( preg_replace( '/[^a-z]/i', '', remove_accents( $contact[0] ) ) ) . '.' . $key . '@example.org',
		'emergency_contact_relationship' => explode( '|', $p[6] )[ 'es' === $lang ? 1 : 0 ],
		'invited_by'                     => (string) ( explode( '|', $p[7] )[ 'es' === $lang ? 1 : 0 ] ?? '' ),
		'physical_letters'               => $p[10],
	) );
	$fields_model->set_value( $fields['tshirt'], $id, $p[8] );
	$fields_model->set_value( $fields['lift'], $id, $p[9] ? '1' : '0' );
	$ids[ $key ] = (int) $id;
	$i++;
}

$attendant_model->update( $ids['thomas'], array(
	'retreat_id'        => $lent,
	'incompatibilities' => dfx_manual_t( 'Not in the same room as Samuel Grant (they snore)', 'No en la misma habitación que Samuel Iglesias (roncan los dos)' ),
	'notes'             => dfx_manual_t( 'First retreat', 'Primer retiro' ),
	'internal_notes'    => dfx_manual_t( 'His wife will bring a surprise on Saturday', 'Su mujer traerá una sorpresa el sábado' ),
) + (array) $attendant_model->get( $ids['thomas'] ) );
$attendant_model->update( $ids['michael'], array(
	'notes' => dfx_manual_t( 'Will arrive on Saturday morning', 'Llegará el sábado por la mañana' ),
) + (array) $attendant_model->get( $ids['michael'] ) );
$fields_model->set_value( $fields['diet'], $ids['thomas'], dfx_manual_t( 'Vegetarian', 'Vegetariano' ) );
$fields_model->set_value( $fields['diet'], $ids['patrick'], dfx_manual_t( 'Allergic to nuts', 'Alergia a los frutos secos' ) );

// A few attendants for the other two retreats.
foreach ( array( array( 'Gregory', 'Hale', 'Gregorio', 'Sáez Luna' ), array( 'Simon', 'Price', 'Simón', 'Arias Mora' ) ) as $n => $p ) {
	$attendant_model->create( array(
		'retreat_id' => $advent, 'name' => dfx_manual_t( $p[0], $p[2] ), 'surnames' => dfx_manual_t( $p[1], $p[3] ),
		'date_of_birth' => '1980-01-0' . ( $n + 1 ), 'emergency_contact_name' => dfx_manual_t( 'Paula', 'Paula' ),
		'emergency_contact_phone' => dfx_manual_t( '555-0199', '600 000 199' ),
	) );
}
foreach ( array( array( 'Lily', 'Evans', 'Irene', 'Blanco Ruiz' ), array( 'Noah', 'Hart', 'Hugo', 'Pastor Vera' ), array( 'Emma', 'Stone', 'Lola', 'Cuevas Gil' ) ) as $n => $p ) {
	$attendant_model->create( array(
		'retreat_id' => $youth, 'name' => dfx_manual_t( $p[0], $p[2] ), 'surnames' => dfx_manual_t( $p[1], $p[3] ),
		'date_of_birth' => '2011-0' . ( $n + 3 ) . '-15', 'emergency_contact_name' => dfx_manual_t( 'Ruth', 'Rut' ),
		'emergency_contact_phone' => dfx_manual_t( '555-0188', '600 000 188' ),
	) );
}

/* --------------------------------------------------------------- letters -- */

$message_model = new DFXPRL_ConfidentialMessage();
$file_model    = new DFXPRL_MessageFile();
$print_log     = new DFXPRL_PrintLog();
$fixtures      = dirname( __DIR__, 3 ) . '/tests/fixtures/letters/';
$own_files     = 'files/' . $lang . '/'; // made by make-files.js, in the manual's language

/** A letter: text when $files is empty, otherwise the files, named in the manual's language. */
$letter = function ( $attendant, $sender, $email, $days_ago, $text, $files = array() ) use ( $message_model, $file_model, $fixtures, $wpdb, $db ) {
	// $files: file name in the letter => a fixture of the tests, or one of files/<lang>/.
	$id = $message_model->create( array(
		'attendant_id' => $attendant,
		'sender_name'  => $sender,
		'sender_email' => $email,
		'content'      => $files ? 'File upload message' : $text, // what the form stores for file letters
		'message_type' => $files ? 'file' : 'text',
	) );
	foreach ( $files as $name => $fixture ) {
		$tmp = wp_tempnam( $name );
		copy( 0 === strpos( $fixture, 'files/' ) ? __DIR__ . '/' . $fixture : $fixtures . $fixture, $tmp );
		$file_model->create( array(
			'message_id'        => $id,
			'original_filename' => $name,
			'file_type'         => wp_check_filetype( $name )['type'],
			'file_size'         => filesize( $tmp ),
			'tmp_name'          => $tmp,
		) );
		wp_delete_file( $tmp );
	}
	$when = gmdate( 'Y-m-d H:i:s', strtotime( "-$days_ago days 18:20" ) + $attendant * 977 % 7200 );
	$wpdb->update( $db->get_messages_table(), array( 'submitted_at' => $when ), array( 'id' => $id ) );
	return (int) $id;
};

$printed = function ( $message, $user, $days_ago ) use ( $print_log, $wpdb, $db ) {
	$log = $print_log->log_print( $message, $user );
	$wpdb->update( $db->get_message_print_log_table(), array( 'printed_at' => gmdate( 'Y-m-d H:i:s', strtotime( "-$days_ago days 21:05" ) ) ), array( 'id' => $log ) );
};

$body = function ( $en, $es ) {
	return '<p>' . implode( '</p><p>', explode( "\n", dfx_manual_t( $en, $es ) ) ) . '</p>';
};

$m = array();
$m['sarah']  = $letter( $ids['thomas'], dfx_manual_t( 'Sarah', 'Elena' ), 'sarah.thomas@example.org', 9,
	$body( "Dear Tom,\nTwenty years together and you still surprise me. Enjoy every minute of this weekend.\nWith all my love, Sarah", "Querido Javier:\nVeinte años juntos y todavía me sorprendes. Disfruta cada minuto de este fin de semana.\nCon todo mi cariño, Elena" ) );
$m['kids']   = $letter( $ids['thomas'], dfx_manual_t( 'Your children, Lucy and Ben', 'Tus hijos, Lucía y Bruno' ), '', 7, '',
	array( dfx_manual_t( 'drawing-for-dad.png', 'dibujo-para-papa.png' ) => $own_files . 'drawing.png' ) );
$m['peter']  = $letter( $ids['thomas'], dfx_manual_t( 'Peter Collins', 'Pablo Serrano' ), 'peter.collins@example.org', 5, '',
	array( dfx_manual_t( 'letter-to-tom.pdf', 'carta-para-javier.pdf' ) => $own_files . 'letter.pdf' ) );
$m['mum']    = $letter( $ids['thomas'], dfx_manual_t( 'Mum', 'Mamá' ), '', 2,
	$body( "My dear son,\nI pray for you every day. I am so proud of the man you have become.\nMum", "Hijo mío:\nRezo por ti todos los días. Estoy muy orgullosa del hombre en que te has convertido.\nMamá" ) );
$m['anne']   = $letter( $ids['peter'], dfx_manual_t( 'Mum and Dad', 'Papá y mamá' ), 'anne.peter@example.org', 6,
	$body( "Peter, we love you very much. Open your heart this weekend.", "Pablo, te queremos muchísimo. Abre el corazón este fin de semana." ) );
$m['photo']  = $letter( $ids['peter'], dfx_manual_t( 'Your godfather', 'Tu padrino' ), '', 3, '',
	array( dfx_manual_t( 'us-in-the-mountains.jpg', 'en-la-montana.jpg' ) => 'foto-vertical.jpg' ) );
$m['rachel'] = $letter( $ids['daniel'], dfx_manual_t( 'Rachel', 'Raquel' ), '', 4, '',
	array( dfx_manual_t( 'for-my-brother.docx', 'para-mi-hermano.docx' ) => 'carta-dos-paginas.docx' ) );
$m['kate']   = $letter( $ids['michael'], dfx_manual_t( 'Kate', 'Pilar' ), 'kate.michael@example.org', 8,
	$body( "Michael, thirty years of marriage and every day I thank God for you.", "Miguel Ángel, treinta años casados y cada día doy gracias a Dios por ti." ) );
$m['team']   = $letter( $ids['michael'], dfx_manual_t( 'Your friends from the choir', 'Tus amigos del coro' ), '', 1, '',
	array(
		dfx_manual_t( 'photo-1.jpg', 'foto-1.jpg' ) => 'foto-vertical.jpg',
		dfx_manual_t( 'photo-2.jpg', 'foto-2.jpg' ) => 'foto-girada.jpg',
	) );
$m['mary']   = $letter( $ids['james'], dfx_manual_t( 'Mum', 'Mamá' ), 'mary.james@example.org', 6,
	$body( "James, I knew this day would come. Let yourself be loved.", "Jaime, sabía que este día llegaría. Déjate querer." ) );
$m['grant']  = $letter( $ids['samuel'], dfx_manual_t( 'Dad', 'Papá' ), '', 2,
	$body( "Sam, I am very proud of you. See you on Sunday.", "Samuel, estoy muy orgulloso de ti. Nos vemos el domingo." ) );
$m['joan']   = $letter( $ids['patrick'], dfx_manual_t( 'Mum', 'Mamá' ), 'joan.patrick@example.org', 3,
	$body( "Pat, enjoy it. We are all praying for you.", "Ignacio, disfrútalo. Estamos todos rezando por ti." ) );
// Letters for attendants who will withdraw: two can be returned by email, one cannot.
$m['alice']  = $letter( $ids['francis'], dfx_manual_t( 'Alice', 'Alicia' ), 'alice.webb@example.org', 6,
	$body( "Francis, whatever happens this weekend, I am with you.", "Francisco, pase lo que pase este fin de semana, estoy contigo." ) );
$m['neigh']  = $letter( $ids['francis'], dfx_manual_t( 'Your neighbours', 'Tus vecinos' ), '', 4,
	$body( "Have a wonderful retreat!", "¡Que tengas un retiro estupendo!" ) );
$m['ruth']   = $letter( $ids['martin'], dfx_manual_t( 'Ruth', 'Marta' ), 'ruth.shaw@example.org', 5,
	$body( "Martin, I am so happy you are going.", "Martín, me alegro mucho de que vayas." ) );

$printed( $m['sarah'], $users['jose'], 3 );
$printed( $m['kids'], $users['jose'], 3 );
$printed( $m['sarah'], $users['maria'], 1 );
$printed( $m['anne'], $users['jose'], 3 );
$printed( $m['kate'], $users['jose'], 3 );
$printed( $m['mary'], $users['maria'], 2 );

/* ------------------------------------------------------------ withdrawals -- */

$attendant_model->withdraw( $ids['francis'], $users['maria'] );
$attendant_model->withdraw( $ids['martin'], $users['maria'] );

/* ------------------------------------------------------------ contact log -- */

$contact_log = new DFXPRL_Attendant_Log();
$log = function ( $attendant, $user, $days_ago, $en, $es ) use ( $contact_log, $wpdb, $db ) {
	$id = $contact_log->add( $attendant, gmdate( 'Y-m-d', strtotime( "-$days_ago days" ) ), dfx_manual_t( $en, $es ), $user );
	$wpdb->update( $db->get_attendant_log_table(), array( 'created_at' => gmdate( 'Y-m-d H:i:s', strtotime( "-$days_ago days 19:30" ) ) ), array( 'id' => $id ) );
};
$log( $ids['thomas'], $users['maria'], 12, 'Called Sarah, his wife. She will send the link to his parents and his brother.', 'Llamé a Elena, su mujer. Pasará el enlace a sus padres y a su hermano.' );
$log( $ids['thomas'], $users['jose'], 4, 'Sarah says the children are making a drawing.', 'Elena dice que los niños están haciendo un dibujo.' );
$log( $ids['peter'], $users['maria'], 10, 'Sent the invitation message to his mother by WhatsApp.', 'Mandé el mensaje de invitación a su madre por WhatsApp.' );
$log( $ids['andrew'], $users['jose'], 6, 'No answer from Laura. Try again on Thursday.', 'Laura no contesta. Volver a llamar el jueves.' );
$log( $ids['andrew'], $users['jose'], 2, 'Spoke to Laura: she will write this weekend.', 'Hablé con Laura: escribirá este fin de semana.' );

/* ---------------------------------------------------------- global setup -- */

update_option( 'dfxprl_audit_logs', array() ); // the deletions above are not part of the demo
update_option( 'dfxprl_message_retention_days', 180 );
update_option( 'dfxprl_audit_log_retention_days', 730 );
update_option( 'dfx_manual_ids', $ids );

echo wp_json_encode( array(
	'lent'    => (int) $lent,
	'advent'  => (int) $advent,
	'youth'   => (int) $youth,
	'thomas'  => $ids['thomas'],
	'peter'   => $ids['peter'],
	'francis' => $ids['francis'],
	'letters' => $m,
	'token'   => $attendant_model->get( $ids['thomas'] )->message_url_token,
	'users'   => $users,
) ) . "\n";
