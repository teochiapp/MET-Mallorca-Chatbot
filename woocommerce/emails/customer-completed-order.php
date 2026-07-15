<?php
/**
 * Customer completed order email - MET Mallorca Express Transfer
 *
 * Plantilla HÍBRIDA: muestra el bloque completo de datos de traslado cuando
 * el pedido viene del chatbot MET (tiene _met_booking_data), y usa el flujo
 * estándar de WooCommerce para cualquier otro tipo de pedido (chauffeur, manual, etc.)
 *
 * Compatible con WooCommerce >= 8.x y la feature flag email_improvements (v10.4+).
 *
 * Para instalar: copiar a kadence-child/woocommerce/emails/customer-completed-order.php
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package MET_Chatbot
 * @version 10.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Compatibilidad con WooCommerce 10.4+ (email_improvements feature flag)
$email_improvements_enabled = false;
if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
	$email_improvements_enabled = \Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( 'email_improvements' );
}

// ─────────────────────────────────────────────────────────────────────────────
// DETECTAR SI EL PEDIDO VIENE DEL CHATBOT MET
// Buscamos _met_booking_data en los items o en el producto asociado
// ─────────────────────────────────────────────────────────────────────────────
$met_booking_data    = null;
$met_price_breakdown = null;
$met_booking_number  = '';
$met_item_metas      = array(); // metadata pública visible del item (Origen, Destino, etc.)

foreach ( $order->get_items() as $item_id => $item ) {

	$booking_data    = $item->get_meta( '_met_booking_data' );
	$price_breakdown = $item->get_meta( '_met_price_breakdown' );

	// Fallback: buscar en el producto si no está en el item
	if ( empty( $booking_data ) ) {
		$booking_data = get_post_meta( $item->get_product_id(), '_met_booking_data', true );
	}
	if ( empty( $price_breakdown ) ) {
		$price_breakdown = get_post_meta( $item->get_product_id(), '_met_price_breakdown', true );
	}

	if ( ! empty( $booking_data ) && is_array( $booking_data ) ) {
		$met_booking_data    = $booking_data;
		$met_price_breakdown = ( ! empty( $price_breakdown ) && is_array( $price_breakdown ) ) ? $price_breakdown : null;
		$met_booking_number  = ! empty( $booking_data['booking_number'] )
			? $booking_data['booking_number']
			: get_post_meta( $item->get_product_id(), '_met_booking_number', true );
		break; // Solo necesitamos el primero
	}
}

$is_met_booking = ! empty( $met_booking_data );

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<p>
<?php
if ( ! empty( $order->get_billing_first_name() ) ) {
	if ( $is_met_booking ) {
		/* translators: %s: Customer first name */
		printf( esc_html__( 'Hola %s,', 'woocommerce' ), esc_html( $order->get_billing_first_name() ) );
	} else {
		/* translators: %s: Customer first name */
		printf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $order->get_billing_first_name() ) );
	}
} else {
	if ( $is_met_booking ) {
		esc_html_e( 'Hola,', 'woocommerce' );
	} else {
		esc_html_e( 'Hi,', 'woocommerce' );
	}
}
?>
</p>

<?php if ( $is_met_booking ) : ?>
	<p><?php esc_html_e( '¡Tu reserva con Mallorca Express Transfer ha sido confirmada! A continuación encontrarás todos los detalles de tu traslado.', 'met-chatbot' ); ?></p>
<?php else : ?>
	<p><?php esc_html_e( 'We have finished processing your order.', 'woocommerce' ); ?></p>
	<?php if ( $email_improvements_enabled ) : ?>
		<p><?php esc_html_e( 'Here\'s a reminder of what you\'ve ordered:', 'woocommerce' ); ?></p>
	<?php endif; ?>
<?php endif; ?>

<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php
// =============================================================================
// BLOQUE MET: Solo se muestra para pedidos del chatbot
// =============================================================================
if ( $is_met_booking ) :

	$booking_data    = $met_booking_data;
	$price_breakdown = $met_price_breakdown;

	// ── Etiquetas ──
	$route_type   = isset( $booking_data['route_type'] ) ? $booking_data['route_type'] : '';
	$route_labels = array(
		'point_to_airport' => 'Traslado al Aeropuerto',
		'airport'          => 'Traslado desde el Aeropuerto',
	);
	$route_label  = isset( $route_labels[ $route_type ] ) ? $route_labels[ $route_type ] : 'Traslado Privado';

	$pet_labels = array(
		'small_dog' => 'Perro pequeño',
		'large_dog' => 'Perro grande',
		'cat'       => 'Gato',
		'no'        => '',
	);
?>

	<!-- ══════════════════════════════════════════════════
	     TARJETA AZUL: DETALLES DEL TRASLADO
	     ══════════════════════════════════════════════════ -->
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#f0f7ff;border-radius:10px;margin:0 0 20px;border:1px solid #c3ddf5;">
		<tr>
			<td style="padding:16px 24px 6px;">
				<h2 style="margin:0 0 4px;font-size:16px;color:#003580;font-family:Arial,sans-serif;">
					Detalles del Traslado
				</h2>
				<?php if ( $met_booking_number ) : ?>
				<p style="margin:0 0 10px;font-size:12px;color:#666;font-family:Arial,sans-serif;">
					Reserva #<?php echo esc_html( $met_booking_number ); ?>
				</p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="padding:4px 24px 16px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="font-family:Arial,sans-serif;font-size:14px;color:#333;">

					<!-- Tipo de traslado -->
					<tr>
						<td width="38%" style="padding:6px 0;color:#555;vertical-align:top;"><strong>Tipo de traslado</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $route_label ); ?></td>
					</tr>

					<?php if ( ! empty( $booking_data['origin'] ) ) : ?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>Origen</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $booking_data['origin'] ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $booking_data['destination'] ) ) : ?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>Destino</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $booking_data['destination'] ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $booking_data['datetime'] ) ) : ?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>Fecha y hora</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $booking_data['datetime'] ); ?></td>
					</tr>
					<?php endif; ?>

					<?php
					$passengers = isset( $booking_data['passengers'] ) ? $booking_data['passengers'] : '';
					if ( $passengers !== '' && $passengers !== null ) :
					?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>Pasajeros</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $passengers ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $booking_data['flight_number'] ) ) : ?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>N&ordm; de Vuelo</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $booking_data['flight_number'] ); ?></td>
					</tr>
					<?php endif; ?>

					<?php
					$pet_val   = isset( $booking_data['pet'] ) ? $booking_data['pet'] : 'no';
					$pet_label = isset( $pet_labels[ $pet_val ] ) ? $pet_labels[ $pet_val ] : '';
					if ( $pet_val && $pet_val !== 'no' && ! empty( $pet_label ) ) :
					?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>Mascota</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $pet_label ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $booking_data['vehicle'] ) ) : ?>
					<tr style="border-top:1px solid #dce8f5;">
						<td style="padding:6px 0;color:#555;vertical-align:top;"><strong>Vehículo</strong></td>
						<td style="padding:6px 0;vertical-align:top;"><?php echo esc_html( $booking_data['vehicle'] ); ?></td>
					</tr>
					<?php endif; ?>

				</table>
			</td>
		</tr>
	</table>

	<?php
	// ── EXTRAS ──
	$extras      = isset( $booking_data['extras'] ) ? $booking_data['extras'] : array();
	$extras_html = array();
	$extras_map  = array(
		'equipaje_de_mano' => 'Equipaje de mano',
		'valijas'          => 'Valijas',
		'alzadores'        => 'Alzadores (booster seat)',
		'sillas_bebe'      => 'Sillas de bebé',
		'bolsa_golf'       => 'Bolsa de golf',
		'bicicleta'        => 'Bicicleta',
	);

	foreach ( $extras_map as $key => $label ) {
		$val = isset( $extras[ $key ] ) ? $extras[ $key ] : null;
		if ( is_array( $val ) ) {
			$qty = intval( isset( $val['cantidad'] ) ? $val['cantidad'] : 0 );
			if ( $qty > 0 ) {
				$sub           = floatval( isset( $val['subtotal'] ) ? $val['subtotal'] : 0 );
				$extras_html[] = esc_html( $label ) . ': ' . $qty
					. ( $sub > 0 ? ' &mdash; &euro;' . number_format( $sub, 2 ) : '' );
			}
		} elseif ( intval( $val ) > 0 ) {
			$extras_html[] = esc_html( $label ) . ': ' . intval( $val );
		}
	}

	if ( ! empty( $extras_html ) ) :
	?>
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#fffbf0;border-radius:10px;margin:0 0 20px;border:1px solid #f0d080;">
		<tr>
			<td style="padding:14px 24px 6px;">
				<h2 style="margin:0 0 6px;font-size:15px;color:#7a5800;font-family:Arial,sans-serif;">Extras incluidos</h2>
			</td>
		</tr>
		<tr>
			<td style="padding:0 24px 14px;font-family:Arial,sans-serif;font-size:14px;color:#333;">
				<ul style="margin:0;padding-left:18px;">
					<?php foreach ( $extras_html as $extra_line ) : ?>
					<li style="padding:3px 0;"><?php echo $extra_line; ?></li>
					<?php endforeach; ?>
				</ul>
			</td>
		</tr>
	</table>
	<?php endif; ?>

	<?php
	// ── DESGLOSE DE PRECIO ──
	if ( ! empty( $price_breakdown ) && is_array( $price_breakdown ) ) :
	?>
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#f0fff4;border-radius:10px;margin:0 0 20px;border:1px solid #a8d5b5;">
		<tr>
			<td style="padding:14px 24px 6px;">
				<h2 style="margin:0 0 6px;font-size:15px;color:#1a5c2e;font-family:Arial,sans-serif;">Desglose del precio</h2>
			</td>
		</tr>
		<tr>
			<td style="padding:0 24px 14px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="font-family:Arial,sans-serif;font-size:14px;color:#333;">

					<?php if ( ! empty( $price_breakdown['base_price'] ) && floatval( $price_breakdown['base_price'] ) > 0 ) : ?>
					<tr>
						<td style="padding:4px 0;">Precio base</td>
						<td align="right" style="padding:4px 0;">&euro;<?php echo number_format( floatval( $price_breakdown['base_price'] ), 2 ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $price_breakdown['vehicle_supplement'] ) && floatval( $price_breakdown['vehicle_supplement'] ) > 0 ) : ?>
					<tr>
						<td style="padding:4px 0;">Suplemento vehículo</td>
						<td align="right" style="padding:4px 0;">&euro;<?php echo number_format( floatval( $price_breakdown['vehicle_supplement'] ), 2 ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $price_breakdown['extra_passengers'] ) && floatval( $price_breakdown['extra_passengers'] ) > 0 ) : ?>
					<tr>
						<td style="padding:4px 0;">Pasajeros extra</td>
						<td align="right" style="padding:4px 0;">&euro;<?php echo number_format( floatval( $price_breakdown['extra_passengers'] ), 2 ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $price_breakdown['extras'] ) && is_array( $price_breakdown['extras'] ) ) : ?>
						<?php foreach ( $price_breakdown['extras'] as $extra_name => $extra_price ) : ?>
						<tr>
							<td style="padding:4px 0;"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $extra_name ) ) ); ?></td>
							<td align="right" style="padding:4px 0;">&euro;<?php echo number_format( floatval( $extra_price ), 2 ); ?></td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>

					<tr style="border-top:2px solid #a8d5b5;">
						<td style="padding:8px 0 4px;font-weight:bold;font-size:15px;">TOTAL</td>
						<td align="right" style="padding:8px 0 4px;font-weight:bold;font-size:15px;color:#1a5c2e;">
							&euro;<?php echo number_format( floatval( $price_breakdown['total'] ), 2 ); ?>
						</td>
					</tr>

				</table>
			</td>
		</tr>
	</table>
	<?php endif; ?>

<?php endif; // end $is_met_booking ?>

<?php
// =============================================================================
// SECCIÓN ESTÁNDAR DE WOOCOMMERCE (aplica SIEMPRE: chatbot + otros sistemas)
// =============================================================================

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 * @since 2.5.0
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 * @hooked WC_Emails::email_address() Shows email address
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

/**
 * Additional content defined in email settings (WooCommerce standard).
 */
if ( ! empty( $additional_content ) ) {
	echo $email_improvements_enabled
		? '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">'
		: '';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}
?>

<?php if ( $is_met_booking ) : ?>
<p style="margin:24px 0 8px;font-family:Arial,sans-serif;font-size:14px;color:#444;">
	Si tienes alguna pregunta sobre tu reserva, no dudes en contactarnos respondiendo a este correo
	o escribiéndonos a <a href="mailto:info@metmallorca.com" style="color:#003580;">info@metmallorca.com</a>.
</p>
<p style="margin:0 0 24px;font-family:Arial,sans-serif;font-size:14px;color:#444;">
	¡Te esperamos en Mallorca!
</p>
<?php endif; ?>

<?php
/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
