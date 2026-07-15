<?php
/**
 * Admin new order email - MET Mallorca Express Transfer
 *
 * Email enviado al administrador cuando se crea un nuevo pedido.
 * Muestra todos los datos del traslado (pasajeros, origen, destino, extras,
 * desglose de precio) cuando el pedido viene del chatbot MET.
 * Para pedidos de otros sistemas usa el flujo estándar de WooCommerce.
 *
 * Compatible con WooCommerce >= 8.x y la feature flag email_improvements (v10.4+).
 *
 * Para instalar: copiar a kadence-child/woocommerce/emails/admin-new-order.php
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package MET_Chatbot
 * @version 10.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Compatibilidad con WooCommerce 10.4+
$email_improvements_enabled = false;
if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
	$email_improvements_enabled = \Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( 'email_improvements' );
}

// =============================================================================
// DETECTAR SI EL PEDIDO VIENE DEL CHATBOT MET
// =============================================================================
$met_booking_data    = null;
$met_price_breakdown = null;
$met_booking_number  = '';

foreach ( $order->get_items() as $item_id => $item ) {

	$booking_data    = $item->get_meta( '_met_booking_data' );
	$price_breakdown = $item->get_meta( '_met_price_breakdown' );

	$product_id = $item->get_product_id();
	if ( empty( $booking_data ) && $product_id ) {
		$booking_data = get_post_meta( $product_id, '_met_booking_data', true );
	}
	if ( empty( $price_breakdown ) && $product_id ) {
		$price_breakdown = get_post_meta( $product_id, '_met_price_breakdown', true );
	}

	if ( ! empty( $booking_data ) && is_array( $booking_data ) ) {
		$met_booking_data    = $booking_data;
		$met_price_breakdown = ( ! empty( $price_breakdown ) && is_array( $price_breakdown ) ) ? $price_breakdown : null;
		$met_booking_number  = ! empty( $booking_data['booking_number'] )
			? $booking_data['booking_number']
			: get_post_meta( $product_id, '_met_booking_number', true );
		break;
	}
}

$is_met_booking = ! empty( $met_booking_data );

/*
 * @hooked WC_Emails::email_header()
 */
do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<p>
<?php
if ( $is_met_booking ) {
	esc_html_e( 'Se ha recibido un nuevo pedido de traslado a través del chatbot. Los detalles completos se muestran a continuación.', 'met-chatbot' );
} else {
	printf(
		/* translators: 1: Order number 2: Customer full name */
		esc_html__( 'You have received an order from %1$s. Your order is as follows:', 'woocommerce' ),
		esc_html( $order->get_formatted_billing_full_name() )
	);
}
?>
</p>

<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php
// =============================================================================
// BLOQUE MET: Resumen del traslado para el admin
// =============================================================================
if ( $is_met_booking ) :

	$booking_data    = $met_booking_data;
	$price_breakdown = $met_price_breakdown;

	$route_type   = isset( $booking_data['route_type'] ) ? $booking_data['route_type'] : '';
	$route_labels = array(
		'point_to_airport' => 'Traslado al Aeropuerto',
		'airport'          => 'Traslado desde el Aeropuerto',
	);
	$route_label = isset( $route_labels[ $route_type ] ) ? $route_labels[ $route_type ] : 'Traslado Privado';

	$pet_labels = array(
		'small_dog' => 'Perro pequeño',
		'large_dog' => 'Perro grande',
		'cat'       => 'Gato',
		'no'        => '',
	);

	// Datos del cliente
	$customer_name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
	$customer_email = $order->get_billing_email();
	$customer_phone = $order->get_billing_phone();
?>

	<!-- ══ ALERTA: NUEVA RESERVA ══ -->
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#003580;border-radius:10px;margin:0 0 20px;">
		<tr>
			<td style="padding:16px 24px;text-align:center;">
				<p style="margin:0;font-family:Arial,sans-serif;font-size:18px;font-weight:bold;color:#fff;">
					NUEVA RESERVA — <?php echo esc_html( $route_label ); ?>
				</p>
				<?php if ( $met_booking_number ) : ?>
				<p style="margin:6px 0 0;font-family:Arial,sans-serif;font-size:13px;color:#a8c8f5;">
					Reserva #<?php echo esc_html( $met_booking_number ); ?>
					&nbsp;&bull;&nbsp;
					Pedido WC #<?php echo esc_html( $order->get_order_number() ); ?>
				</p>
				<?php endif; ?>
			</td>
		</tr>
	</table>

	<!-- ══ DOS COLUMNAS: CLIENTE | TRASLADO ══ -->
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="margin:0 0 20px;">
		<tr valign="top">

			<!-- Columna Izquierda: Datos del cliente -->
			<td width="48%" style="padding-right:10px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="background:#f8f9fa;border-radius:10px;border:1px solid #dee2e6;">
					<tr>
						<td style="padding:14px 18px 6px;">
							<h3 style="margin:0 0 8px;font-size:14px;color:#495057;font-family:Arial,sans-serif;text-transform:uppercase;letter-spacing:0.5px;">
								Cliente
							</h3>
						</td>
					</tr>
					<tr>
						<td style="padding:0 18px 14px;font-family:Arial,sans-serif;font-size:13px;color:#333;line-height:1.7;">
							<?php if ( $customer_name ) : ?>
							<strong><?php echo esc_html( $customer_name ); ?></strong><br>
							<?php endif; ?>
							<?php if ( $customer_email ) : ?>
							<a href="mailto:<?php echo esc_attr( $customer_email ); ?>"
								style="color:#003580;"><?php echo esc_html( $customer_email ); ?></a><br>
							<?php endif; ?>
							<?php if ( $customer_phone ) : ?>
							<a href="tel:<?php echo esc_attr( $customer_phone ); ?>"
								style="color:#003580;"><?php echo esc_html( $customer_phone ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</td>

			<!-- Columna Derecha: Resumen del traslado -->
			<td width="48%" style="padding-left:10px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="background:#f0f7ff;border-radius:10px;border:1px solid #c3ddf5;">
					<tr>
						<td style="padding:14px 18px 6px;">
							<h3 style="margin:0 0 8px;font-size:14px;color:#003580;font-family:Arial,sans-serif;text-transform:uppercase;letter-spacing:0.5px;">
								Traslado
							</h3>
						</td>
					</tr>
					<tr>
						<td style="padding:0 18px 14px;font-family:Arial,sans-serif;font-size:13px;color:#333;line-height:1.9;">
							<?php if ( ! empty( $booking_data['datetime'] ) ) : ?>
							<strong>Fecha/Hora:</strong> <?php echo esc_html( $booking_data['datetime'] ); ?><br>
							<?php endif; ?>
							<?php
							$passengers = isset( $booking_data['passengers'] ) ? $booking_data['passengers'] : '';
							if ( $passengers !== '' && $passengers !== null ) :
							?>
							<strong>Pasajeros:</strong> <?php echo esc_html( $passengers ); ?><br>
							<?php endif; ?>
							<?php if ( ! empty( $booking_data['flight_number'] ) ) : ?>
							<strong>Vuelo:</strong> <?php echo esc_html( $booking_data['flight_number'] ); ?><br>
							<?php endif; ?>
							<?php
							$pet_val   = isset( $booking_data['pet'] ) ? $booking_data['pet'] : 'no';
							$pet_label = isset( $pet_labels[ $pet_val ] ) ? $pet_labels[ $pet_val ] : '';
							if ( $pet_val && $pet_val !== 'no' && ! empty( $pet_label ) ) :
							?>
							<strong>Mascota:</strong> <?php echo esc_html( $pet_label ); ?><br>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</td>

		</tr>
	</table>

	<!-- ══ RUTA ══ -->
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#fff;border-radius:10px;margin:0 0 20px;border:2px solid #c3ddf5;">
		<tr>
			<td style="padding:16px 24px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="font-family:Arial,sans-serif;font-size:15px;color:#333;">
					<tr valign="middle">
						<td style="width:42%;padding:8px 12px;background:#e8f2ff;border-radius:8px;text-align:center;">
							<p style="margin:0 0 2px;font-size:11px;color:#666;text-transform:uppercase;">Origen</p>
							<p style="margin:0;font-weight:bold;color:#003580;">
								<?php echo esc_html( isset( $booking_data['origin'] ) ? $booking_data['origin'] : '—' ); ?>
							</p>
						</td>
						<td style="width:16%;text-align:center;font-size:22px;color:#003580;padding:0 8px;">
							&#10132;
						</td>
						<td style="width:42%;padding:8px 12px;background:#e8f2ff;border-radius:8px;text-align:center;">
							<p style="margin:0 0 2px;font-size:11px;color:#666;text-transform:uppercase;">Destino</p>
							<p style="margin:0;font-weight:bold;color:#003580;">
								<?php echo esc_html( isset( $booking_data['destination'] ) ? $booking_data['destination'] : '—' ); ?>
							</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>

	<?php
	// ══ EXTRAS ══
	$extras      = isset( $booking_data['extras'] ) ? $booking_data['extras'] : array();
	$extras_rows = array();
	$extras_map  = array(
		'equipaje_de_mano' => 'Equipaje de mano',
		'valijas'          => 'Valijas',
		'alzadores'        => 'Alzadores (booster)',
		'sillas_bebe'      => 'Sillas de bebé',
		'bolsa_golf'       => 'Bolsa de golf',
		'bicicleta'        => 'Bicicleta',
	);

	foreach ( $extras_map as $key => $label ) {
		$val = isset( $extras[ $key ] ) ? $extras[ $key ] : null;
		if ( is_array( $val ) ) {
			$qty = intval( isset( $val['cantidad'] ) ? $val['cantidad'] : 0 );
			if ( $qty > 0 ) {
				$sub          = floatval( isset( $val['subtotal'] ) ? $val['subtotal'] : 0 );
				$extras_rows[] = array( 'label' => $label, 'qty' => $qty, 'sub' => $sub );
			}
		} elseif ( intval( $val ) > 0 ) {
			$extras_rows[] = array( 'label' => $label, 'qty' => intval( $val ), 'sub' => 0 );
		}
	}

	if ( ! empty( $extras_rows ) ) :
	?>
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#fffbf0;border-radius:10px;margin:0 0 20px;border:1px solid #f0d080;">
		<tr>
			<td style="padding:12px 24px 6px;">
				<h3 style="margin:0 0 6px;font-size:14px;color:#7a5800;font-family:Arial,sans-serif;text-transform:uppercase;letter-spacing:0.5px;">
					Extras
				</h3>
			</td>
		</tr>
		<tr>
			<td style="padding:0 24px 12px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="font-family:Arial,sans-serif;font-size:13px;color:#333;">
					<?php foreach ( $extras_rows as $row ) : ?>
					<tr>
						<td style="padding:3px 0;"><?php echo esc_html( $row['label'] ); ?></td>
						<td style="padding:3px 0;text-align:center;width:40px;"><?php echo intval( $row['qty'] ); ?></td>
						<td align="right" style="padding:3px 0;width:80px;">
							<?php echo $row['sub'] > 0 ? '&euro;' . number_format( $row['sub'], 2 ) : '&mdash;'; ?>
						</td>
					</tr>
					<?php endforeach; ?>
				</table>
			</td>
		</tr>
	</table>
	<?php endif; ?>

	<?php
	// ══ DESGLOSE DE PRECIO ══
	if ( ! empty( $price_breakdown ) && is_array( $price_breakdown ) ) :
	?>
	<table cellpadding="0" cellspacing="0" border="0" width="100%"
		style="background:#f0fff4;border-radius:10px;margin:0 0 20px;border:1px solid #a8d5b5;">
		<tr>
			<td style="padding:12px 24px 6px;">
				<h3 style="margin:0 0 6px;font-size:14px;color:#1a5c2e;font-family:Arial,sans-serif;text-transform:uppercase;letter-spacing:0.5px;">
					Desglose del precio
				</h3>
			</td>
		</tr>
		<tr>
			<td style="padding:0 24px 12px;">
				<table cellpadding="0" cellspacing="0" border="0" width="100%"
					style="font-family:Arial,sans-serif;font-size:13px;color:#333;">

					<?php if ( ! empty( $price_breakdown['base_price'] ) && floatval( $price_breakdown['base_price'] ) > 0 ) : ?>
					<tr>
						<td style="padding:3px 0;">Precio base</td>
						<td align="right" style="padding:3px 0;">&euro;<?php echo number_format( floatval( $price_breakdown['base_price'] ), 2 ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $price_breakdown['vehicle_supplement'] ) && floatval( $price_breakdown['vehicle_supplement'] ) > 0 ) : ?>
					<tr>
						<td style="padding:3px 0;">Suplemento vehículo</td>
						<td align="right" style="padding:3px 0;">&euro;<?php echo number_format( floatval( $price_breakdown['vehicle_supplement'] ), 2 ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $price_breakdown['extra_passengers'] ) && floatval( $price_breakdown['extra_passengers'] ) > 0 ) : ?>
					<tr>
						<td style="padding:3px 0;">Pasajeros extra</td>
						<td align="right" style="padding:3px 0;">&euro;<?php echo number_format( floatval( $price_breakdown['extra_passengers'] ), 2 ); ?></td>
					</tr>
					<?php endif; ?>

					<?php if ( ! empty( $price_breakdown['extras'] ) && is_array( $price_breakdown['extras'] ) ) : ?>
						<?php foreach ( $price_breakdown['extras'] as $extra_name => $extra_price ) : ?>
						<tr>
							<td style="padding:3px 0;"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $extra_name ) ) ); ?></td>
							<td align="right" style="padding:3px 0;">&euro;<?php echo number_format( floatval( $extra_price ), 2 ); ?></td>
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
// SECCIÓN ESTÁNDAR DE WOOCOMMERCE (aplica SIEMPRE)
// =============================================================================

/*
 * @hooked WC_Emails::order_details()
 * @hooked WC_Structured_Data::generate_order_data()
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta()
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details()
 * @hooked WC_Emails::email_address()
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

/**
 * Additional content defined in email settings.
 */
if ( ! empty( $additional_content ) ) {
	echo $email_improvements_enabled
		? '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">'
		: '';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}

/*
 * @hooked WC_Emails::email_footer()
 */
do_action( 'woocommerce_email_footer', $email );
