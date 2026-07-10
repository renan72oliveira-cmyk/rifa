<?php


require_once 'settings.php';

function saveLog($conn, $message, $context = null) {
	try {
			$stmt = $conn->prepare("INSERT INTO webhook_logs (message, context) VALUES (?, ?)");
			$stmt->bind_param("ss", $message, $context);
			$stmt->execute();
	} catch (Exception $e) {
			error_log("Erro ao salvar log no banco de dados: " . $e->getMessage());
	}
}

$json_event_logs = file_get_contents('php://input');
$request_context = json_encode([
	'GET' => $_GET,
	'SERVER' => $_SERVER
]);

saveLog($conn, $request_context, $json_event_logs);


if (isset($_GET['notify']) == 'blinkybrv2') {
	$dataBlinkyV2 = file_get_contents('php://input');
	$eventBlinkyV2 = json_decode($dataBlinkyV2, true);

	global $_settings;
	global $conn;

	saveLog($conn, "Webhook BlinkyBR V2 recebido", $eventBlinkyV2 ?? null);

	if (isset($eventBlinkyV2['type']) && $eventBlinkyV2['type'] == 'transaction' && isset($eventBlinkyV2['data']['status']) && $eventBlinkyV2['data']['status'] == 'paid') {
		$transaction_id = $eventBlinkyV2['objectId'];
		$status = $eventBlinkyV2['data']['status'];
		$pedido_id = $eventBlinkyV2['data']['customer']['externalRef'] ?? null;
		$amount = $eventBlinkyV2['data']['amount'] ?? 0;
		$paid_at = $eventBlinkyV2['data']['paidAt'] ?? null;
		

		saveLog($conn, "Webhook Pedido", $pedido_id ?? null);

		// Se não tiver externalRef, tenta buscar pelo metadata ou outros campos
		if (!$pedido_id) {
			$pedido_id = $eventBlinkyV2['data']['metadata']['order_id'] ?? null;
		}
		
		if ($pedido_id) {
			$qry = $conn->query("
				SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id
				FROM order_list o
				INNER JOIN customer_list c ON o.customer_id = c.id
				WHERE o.id = '$pedido_id'
			");

			if ($qry->num_rows > 0) {
				$row = $qry->fetch_assoc();
				$status_order = $row['status'];
				$product_id = $row['product_id'];
				$quantity = $row['quantity'];
				$total_amount = $row['total_amount'];
				$firstname = $row['firstname'];
				$lastname = $row['lastname'];
				$phone = '55' . $row['phone'];
				$ref = $row['referral_id'];
			}

			$product_list = $conn->query("
				SELECT pending_numbers, paid_numbers, qty_numbers
				FROM product_list
				WHERE id = '$product_id'
			");

			if ($product_list->num_rows > 0) {
				$row = $product_list->fetch_assoc();
				$pendingNumbers = $row['pending_numbers'];
				$updatePending = $pendingNumbers - $quantity;
				$paidNumbers = $row['paid_numbers'];
				$updatePaid = $paidNumbers + $quantity;
				$qty_numbers = $row['qty_numbers'];
			}

			if ($ref) {
				$referral = $conn->query("SELECT * FROM referral WHERE referral_code = '$ref'");

				if ($referral->num_rows > 0) {
					$row = $referral->fetch_assoc();
					$status_affiliate = $row['status'];
					$percentage_affiliate = $row['percentage'];
				}
			}

			if ($status === 'paid') {
				if ($status_order == '1') {
					date_default_timezone_set('America/Sao_Paulo');
					$payment_date = $paid_at ? date('Y-m-d H:i:s', strtotime($paid_at)) : date('Y-m-d H:i:s');

					$sql_ol = "
						UPDATE order_list 
						SET status = '2', date_updated = '$payment_date', whatsapp_status = '' 
						WHERE id = '$pedido_id'
					";
					$conn->query($sql_ol);

					$sql_pl = "
						UPDATE product_list 
						SET pending_numbers = '$updatePending', paid_numbers = '$updatePaid' 
						WHERE id = '$product_id'
					";
					$conn->query($sql_pl);

					if ($ref && $status_affiliate == 1) {
						$value = $total_amount * ($percentage_affiliate / 100);
						$aff_sql = "
							UPDATE referral 
							SET amount_pending = amount_pending + $value 
							WHERE referral_code = '$ref'
						";
						$conn->query($aff_sql);
					}

					order_email(
						$_settings->info('email_purchase'),
						'[' . $_settings->info('name') . '] - Pagamento aprovado',
						$pedido_id
					);
					
					// Enviar para Utmify (paid)
					if (function_exists('processPaymentApproved')) {
						processPaymentApproved($pedido_id);
					}
					
					// Log de sucesso
					saveLog($conn, "Pagamento BlinkyBR V2 processado com sucesso - Pedido: $pedido_id", "Status: $status, Amount: $amount, Transaction ID: $transaction_id");
				}
			}
		} else {
			saveLog($conn, "Webhook BlinkyBR V2 - Pedido não encontrado", "Transaction ID: $transaction_id, ExternalRef: $pedido_id");
		}
	}
}


if (isset($_GET['notify']) == 'safepay') {
	$json_event = file_get_contents('php://input', true);
	$event = json_decode($json_event, true);
	$enable_pixel = $_settings->info('enable_pixel');
	$facebook_access_token = $_settings->info('facebook_access_token');
	$facebook_pixel_id = $_settings->info('facebook_pixel_id');
		
	// Verifica se é um evento PIX_IN (pagamento recebido)
	if (isset($event['type']) && $event['type'] == 'PIX_IN') {
		$data = $event['data'];
		$status = $data['status'] ?? NULL;
		$pedido_id = $data['external_reference'] ?? NULL;
		$transaction_id = $data['transaction_id'] ?? NULL;
		$amount = $data['amount'] ?? NULL;
		$client_name = $data['client']['name'] ?? NULL;
		$client_document = $data['client']['document'] ?? NULL;
		
		$product_id = '';
		$ref = '';
		
		// Busca informações do pedido
		$qry = $conn->query('SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id' . "\r\n\t\t\t" . 'FROM order_list o' . "\r\n\t\t\t" . 'INNER JOIN customer_list c ON o.customer_id = c.id' . "\r\n\t\t\t" . 'WHERE o.id = \'' . $pedido_id . '\'');

		if (0 < $qry->num_rows) {
			$row = $qry->fetch_assoc();
			$status_order = $row['status'];
			$product_id = $row['product_id'];
			$quantity = $row['quantity'];
			$total_amount = $row['total_amount'];
			$firstname = $row['firstname'];
			$lastname = $row['lastname'];
			$phone = '55' . $row['phone'] . '';
			$ref = $row['referral_id'];
		}

		// Busca informações do produto
		$product_list = $conn->query("\r\n\t\t\t" . 'SELECT pending_numbers, paid_numbers, qty_numbers' . "\r\n\t\t\t" . 'FROM product_list' . "\r\n\t\t\t" . 'WHERE id = \'' . $product_id . '\'' . "\r\n\t\t\t");

		if (0 < $product_list->num_rows) {
			$row = $product_list->fetch_assoc();
			$pendingNumbers = $row['pending_numbers'];
			$updatePending = $pendingNumbers - $quantity;
			$paidNumbers = $row['paid_numbers'];
			$updatePaid = $paidNumbers + $quantity;
			$qty_numbers = $row['qty_numbers'];
		}

		// Busca informações do afiliado se houver
		if ($ref) {
			$referral = $conn->query('SELECT * FROM referral WHERE referral_code = \'' . $ref . '\'');

			if (0 < $referral->num_rows) {
				$row = $referral->fetch_assoc();
				$status_affiliate = $row['status'];
				$percentage_affiliate = $row['percentage'];
			}
		}

		// Se o pagamento foi aprovado e o pedido ainda está pendente
		if ($status == 'PAID' && $status_order == '1') {
			date_default_timezone_set('America/Sao_Paulo');
			$payment_date = date('Y-m-d H:i:s');
			
			// Atualiza status do pedido para pago
			$sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\', whatsapp_status = \'\' WHERE id = \'' . $pedido_id . '\'';
			$conn->query($sql_ol);
			
			// Atualiza estoque do produto
			$sql_pl = 'UPDATE product_list SET pending_numbers = \'' . $updatePending . '\', paid_numbers = \'' . $updatePaid . '\' WHERE id = \'' . $product_id . '\'';
			$conn->query($sql_pl);

			// Processa comissão do afiliado se houver
			if ($ref && isset($status_affiliate) && $status_affiliate == 1) {
				$value = $total_amount * ($percentage_affiliate / 100);
				$aff_sql = 'UPDATE referral SET amount_pending = amount_pending + ' . $value . ' WHERE referral_code = \'' . $ref . '\'';
				$conn->query($aff_sql);
			}

			// Envia email de confirmação
			order_email($_settings->info('email_purchase'), '[' . $_settings->info('name') . '] - Pagamento aprovado', $pedido_id);
			
			// Enviar para Utmify (paid)
			if (function_exists('processPaymentApproved')) {
				processPaymentApproved($pedido_id);
			}
		
		}
	}
}


if (isset($_GET['notify']) == 'blinkybr') {
	$dataBlinky = file_get_contents('php://input');
	$eventBlinky = json_decode($dataBlinky, true);

	global $_settings;
	global $conn;

	if (isset($eventBlinky['paymentId']) && isset($eventBlinky['status'])) {
			$payment_id = $eventBlinky['paymentId'];
			$status = $eventBlinky['status'];
			$pedido_id = $eventBlinky['externalId']; 
			
			$qry = $conn->query("
					SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id
					FROM order_list o
					INNER JOIN customer_list c ON o.customer_id = c.id
					WHERE o.id = '$pedido_id'
			");

			if ($qry->num_rows > 0) {
					$row = $qry->fetch_assoc();
					$status_order = $row['status'];
					$product_id = $row['product_id'];
					$quantity = $row['quantity'];
					$total_amount = $row['total_amount'];
					$firstname = $row['firstname'];
					$lastname = $row['lastname'];
					$phone = '55' . $row['phone'];
					$ref = $row['referral_id'];
			}

			$product_list = $conn->query("
					SELECT pending_numbers, paid_numbers, qty_numbers
					FROM product_list
					WHERE id = '$product_id'
			");

			if ($product_list->num_rows > 0) {
					$row = $product_list->fetch_assoc();
					$pendingNumbers = $row['pending_numbers'];
					$updatePending = $pendingNumbers - $quantity;
					$paidNumbers = $row['paid_numbers'];
					$updatePaid = $paidNumbers + $quantity;
					$qty_numbers = $row['qty_numbers'];
			}

			if ($ref) {
					$referral = $conn->query("SELECT * FROM referral WHERE referral_code = '$ref'");

					if ($referral->num_rows > 0) {
							$row = $referral->fetch_assoc();
							$status_affiliate = $row['status'];
							$percentage_affiliate = $row['percentage'];
					}
			}

			if ($status === 'APPROVED') {
					if ($status_order == '1') {
							date_default_timezone_set('America/Sao_Paulo');
							$payment_date = date('Y-m-d H:i:s');

							$sql_ol = "
									UPDATE order_list 
									SET status = '2', date_updated = '$payment_date', whatsapp_status = '' 
									WHERE id = '$pedido_id'
							";
							$conn->query($sql_ol);

							$sql_pl = "
									UPDATE product_list 
									SET pending_numbers = '$updatePending', paid_numbers = '$updatePaid' 
									WHERE id = '$product_id'
							";
							$conn->query($sql_pl);

							if ($ref && $status_affiliate == 1) {
									$value = $total_amount * ($percentage_affiliate / 100);
									$aff_sql = "
											UPDATE referral 
											SET amount_pending = amount_pending + $value 
											WHERE referral_code = '$ref'
									";
									$conn->query($aff_sql);
							}

							order_email(
									$_settings->info('email_purchase'),
									'[' . $_settings->info('name') . '] - Pagamento aprovado',
									$pedido_id
							);
							
							// Enviar para Utmify (paid)
							if (function_exists('processPaymentApproved')) {
								processPaymentApproved($pedido_id);
							}
					}
			}
	} 
}


if (isset($_GET['notify']) == 'mercadopago') {
	$json_event = file_get_contents('php://input', true);
	$event = json_decode($json_event);
	$mercadopago_access_token = $_settings->info('mercadopago_access_token');
	$enable_pixel = $_settings->info('enable_pixel');
	$facebook_access_token = $_settings->info('facebook_access_token');
	$facebook_pixel_id = $_settings->info('facebook_pixel_id');

	if (isset($event->type) == 'payment') {
		$url = 'https://api.mercadopago.com/v1/payments/' . $event->data->id . '';
		$headers = ['Accept: application/json', 'Authorization: Bearer ' . $mercadopago_access_token];
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$resposta = curl_exec($ch);
		curl_close($ch);
		$payment_info = json_decode($resposta, true);
		$payment_id = $payment_info['id'];
		$status = $payment_info['status'];
		$payment_type = $payment_info['payment_type_id'];
		$pedido_id = $payment_info['external_reference'];
		$qry = $conn->query('SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id' . "\r\n\t\t\t" . 'FROM order_list o' . "\r\n\t\t\t" . 'INNER JOIN customer_list c ON o.customer_id = c.id' . "\r\n\t\t\t" . 'WHERE o.id = \'' . $pedido_id . '\'');

		if (0 < $qry->num_rows) {
			$row = $qry->fetch_assoc();
			$status_order = $row['status'];
			$product_id = $row['product_id'];
			$quantity = $row['quantity'];
			$total_amount = $row['total_amount'];
			$firstname = $row['firstname'];
			$lastname = $row['lastname'];
			$phone = '55' . $row['phone'] . '';
			$ref = $row['referral_id'];
		}

		$product_list = $conn->query("\r\n\t\t\t" . 'SELECT pending_numbers, paid_numbers, qty_numbers' . "\r\n\t\t\t" . 'FROM product_list' . "\r\n\t\t\t" . 'WHERE id = \'' . $product_id . '\'' . "\r\n\t\t\t");

		if (0 < $product_list->num_rows) {
			$row = $product_list->fetch_assoc();
			$pendingNumbers = $row['pending_numbers'];
			$updatePending = $pendingNumbers - $quantity;
			$paidNumbers = $row['paid_numbers'];
			$updatePaid = $paidNumbers + $quantity;
			$qty_numbers = $row['qty_numbers'];
		}

		if ($ref) {
			$referral = $conn->query('SELECT * FROM referral WHERE referral_code = \'' . $ref . '\'');

			if (0 < $referral->num_rows) {
				$row = $referral->fetch_assoc();
				$status_affiliate = $row['status'];
				$percentage_affiliate = $row['percentage'];
			}
		}

		if ($status == 'approved') {
			if ($status_order == '1') {
				date_default_timezone_set('America/Sao_Paulo');
				$payment_date = date('Y-m-d H:i:s');
				$sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\', whatsapp_status = \'\' WHERE id = \'' . $pedido_id . '\'';
				$conn->query($sql_ol);
				$sql_pl = 'UPDATE product_list SET pending_numbers = \'' . $updatePending . '\', paid_numbers = \'' . $updatePaid . '\' WHERE id = \'' . $product_id . '\'';
				$conn->query($sql_pl);

				if ($ref) {
					if ($ref) {
						if ($status_affiliate == 1) {
							$value = $total_amount * $percentage_affiliate;
							$value = $value / 100;
							$aff_sql = 'UPDATE referral SET amount_pending = amount_pending + ' . $value . ' WHERE referral_code = ' . $ref;
							$conn->query($aff_sql);
						}
					}
				}

				order_email($_settings->info('email_purchase'), '[' . $_settings->info('name') . '] - Pagamento aprovado', $pedido_id);
				
				// Enviar para Utmify (paid)
				if (function_exists('processPaymentApproved')) {
					processPaymentApproved($pedido_id);
				}
			}
		}
	}
}

if (isset($_GET['notify']) == 'openpix') {
	$json_event = file_get_contents('php://input', true);
	$event = json_encode($json_event);
	$event = json_decode($event, true);
	$event = json_decode($event, true);
	$enable_pixel = $_settings->info('enable_pixel');
	$facebook_access_token = $_settings->info('facebook_access_token');
	$facebook_pixel_id = $_settings->info('facebook_pixel_id');
	$status = $event['charge']['status'] ?? NULL;
	$pedido_id = $event['charge']['correlationID'] ?? NULL;
	$eventName = $event['event'] ?? NULL;
	$product_id = '';
	$ref = '';

	if ($eventName == 'OPENPIX:CHARGE_COMPLETED') {
		$qry = $conn->query('SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id' . "\r\n\t\t\t" . 'FROM order_list o' . "\r\n\t\t\t" . 'INNER JOIN customer_list c ON o.customer_id = c.id' . "\r\n\t\t\t" . 'WHERE o.id = \'' . $pedido_id . '\'');

		if (0 < $qry->num_rows) {
			$row = $qry->fetch_assoc();
			$status_order = $row['status'];
			$product_id = $row['product_id'];
			$quantity = $row['quantity'];
			$total_amount = $row['total_amount'];
			$firstname = $row['firstname'];
			$lastname = $row['lastname'];
			$phone = '55' . $row['phone'] . '';
			$ref = $row['referral_id'];
		}

		$product_list = $conn->query("\r\n\t\t\t" . 'SELECT pending_numbers, paid_numbers, qty_numbers' . "\r\n\t\t\t" . 'FROM product_list' . "\r\n\t\t\t" . 'WHERE id = \'' . $product_id . '\'' . "\r\n\t\t\t");

		if (0 < $product_list->num_rows) {
			$row = $product_list->fetch_assoc();
			$pendingNumbers = $row['pending_numbers'];
			$updatePending = $pendingNumbers - $quantity;
			$paidNumbers = $row['paid_numbers'];
			$updatePaid = $paidNumbers + $quantity;
			$qty_numbers = $row['qty_numbers'];
		}

		if ($ref) {
			$referral = $conn->query('SELECT * FROM referral WHERE referral_code = \'' . $ref . '\'');

			if (0 < $referral->num_rows) {
				$row = $referral->fetch_assoc();
				$status_affiliate = $row['status'];
				$percentage_affiliate = $row['percentage'];
			}
		}

		if ($status == 'COMPLETED') {
			if ($status_order == '1') {
				date_default_timezone_set('America/Sao_Paulo');
				$payment_date = date('Y-m-d H:i:s');
				$sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\', whatsapp_status = \'\' WHERE id = \'' . $pedido_id . '\'';
				$conn->query($sql_ol);
				$sql_pl = 'UPDATE product_list SET pending_numbers = \'' . $updatePending . '\', paid_numbers = \'' . $updatePaid . '\' WHERE id = \'' . $product_id . '\'';
				$conn->query($sql_pl);

				if ($ref) {
					if ($ref) {
						if ($status_affiliate == 1) {
							$value = $total_amount * $percentage_affiliate;
							$value = $value / 100;
							$aff_sql = 'UPDATE referral SET amount_pending = amount_pending + ' . $value . ' WHERE referral_code = ' . $ref;
							$conn->query($aff_sql);
						}
					}
				}

				order_email($_settings->info('email_purchase'), '[' . $_settings->info('name') . '] - Pagamento aprovado', $pedido_id);
				
				// Enviar para Utmify (paid)
				if (function_exists('processPaymentApproved')) {
					processPaymentApproved($pedido_id);
				}
			}
		}
	}
}

if (isset($_GET['notify']) == 'pay2m') {
	$json_event = file_get_contents('php://input', true);
	$event = json_decode($json_event, true);
	$enable_pixel = $_settings->info('enable_pixel');
	$facebook_access_token = $_settings->info('facebook_access_token');
	$facebook_pixel_id = $_settings->info('facebook_pixel_id');
	$data = json_decode(json_encode($event['message']), true);
	$status = $data['status'] ?? NULL;
	$reference = $data['reference_code'] ?? NULL;
	$eventName = $event['notification_type'] ?? NULL;
	$product_id = '';
	$ref = '';
	$pedido_id = '';

	if ($eventName == 'PIX:QRCODE') {
		$getId = $conn->query('SELECT id FROM order_list WHERE id_mp = \'' . $reference . '\'');

		if (0 < $getId->num_rows) {
			$row = $getId->fetch_assoc();
			$pedido_id = $row['id'];
		}

		$qry = $conn->query('SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id' . "\r\n\t\t\t" . 'FROM order_list o' . "\r\n\t\t\t" . 'INNER JOIN customer_list c ON o.customer_id = c.id' . "\r\n\t\t\t" . 'WHERE o.id = \'' . $pedido_id . '\'');

		if (0 < $qry->num_rows) {
			$row = $qry->fetch_assoc();
			$status_order = $row['status'];
			$product_id = $row['product_id'];
			$quantity = $row['quantity'];
			$total_amount = $row['total_amount'];
			$firstname = $row['firstname'];
			$lastname = $row['lastname'];
			$phone = '55' . $row['phone'] . '';
			$ref = $row['referral_id'];
		}

		$product_list = $conn->query("\r\n\t\t\t" . 'SELECT pending_numbers, paid_numbers, qty_numbers' . "\r\n\t\t\t" . 'FROM product_list' . "\r\n\t\t\t" . 'WHERE id = \'' . $product_id . '\'' . "\r\n\t\t\t");

		if (0 < $product_list->num_rows) {
			$row = $product_list->fetch_assoc();
			$pendingNumbers = $row['pending_numbers'];
			$updatePending = $pendingNumbers - $quantity;
			$paidNumbers = $row['paid_numbers'];
			$updatePaid = $paidNumbers + $quantity;
			$qty_numbers = $row['qty_numbers'];
		}

		if ($ref) {
			$referral = $conn->query('SELECT * FROM referral WHERE referral_code = \'' . $ref . '\'');

			if (0 < $referral->num_rows) {
				$row = $referral->fetch_assoc();
				$status_affiliate = $row['status'];
				$percentage_affiliate = $row['percentage'];
			}
		}

		if ($status == 'paid') {
			if ($status_order == '1') {
				date_default_timezone_set('America/Sao_Paulo');
				$payment_date = date('Y-m-d H:i:s');
				$sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\', whatsapp_status = \'\' WHERE id = \'' . $pedido_id . '\'';
				$conn->query($sql_ol);
				$sql_pl = 'UPDATE product_list SET pending_numbers = \'' . $updatePending . '\', paid_numbers = \'' . $updatePaid . '\' WHERE id = \'' . $product_id . '\'';
				$conn->query($sql_pl);

				if ($ref) {
					if ($ref) {
						if ($status_affiliate == 1) {
							$value = $total_amount * $percentage_affiliate;
							$value = $value / 100;
							$aff_sql = 'UPDATE referral SET amount_pending = amount_pending + ' . $value . ' WHERE referral_code = ' . $ref;
							$conn->query($aff_sql);
						}
					}
				}

				order_email($_settings->info('email_purchase'), '[' . $_settings->info('name') . '] - Pagamento aprovado', $pedido_id);
				
				// Enviar para Utmify (paid)
				if (function_exists('processPaymentApproved')) {
					processPaymentApproved($pedido_id);
				}
			}
		}
	}
}

if (isset($_GET['notify']) == 'paggue') {
	$json_event = file_get_contents('php://input', true);
	$event = json_decode($json_event, true);
	$enable_pixel = $_settings->info('enable_pixel');
	$facebook_access_token = $_settings->info('facebook_access_token');
	$facebook_pixel_id = $_settings->info('facebook_pixel_id');
	$payment_id = $event['external_id'] ?? NULL;
	$status = $event['status'] ?? NULL;
	$pedido_id = $event['external_id'] ?? NULL;
	$product_id = '';
	$ref = '';
	$qry = $conn->query('SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id' . "\r\n\t\t" . 'FROM order_list o' . "\r\n\t\t" . 'INNER JOIN customer_list c ON o.customer_id = c.id' . "\r\n\t\t" . 'WHERE o.id = \'' . $pedido_id . '\'');

	if (0 < $qry->num_rows) {
		$row = $qry->fetch_assoc();
		$status_order = $row['status'];
		$product_id = $row['product_id'];
		$quantity = $row['quantity'];
		$total_amount = $row['total_amount'];
		$firstname = $row['firstname'];
		$lastname = $row['lastname'];
		$phone = '55' . $row['phone'] . '';
		$ref = $row['referral_id'];
	}

	$product_list = $conn->query("\r\n\t\t" . 'SELECT pending_numbers, paid_numbers, qty_numbers' . "\r\n\t\t" . 'FROM product_list' . "\r\n\t\t" . 'WHERE id = \'' . $product_id . '\'' . "\r\n\t\t");

	if (0 < $product_list->num_rows) {
		$row = $product_list->fetch_assoc();
		$pendingNumbers = $row['pending_numbers'];
		$updatePending = $pendingNumbers - $quantity;
		$paidNumbers = $row['paid_numbers'];
		$updatePaid = $paidNumbers + $quantity;
		$qty_numbers = $row['qty_numbers'];
	}

	if ($ref) {
		$referral = $conn->query('SELECT * FROM referral WHERE referral_code = \'' . $ref . '\'');

		if (0 < $referral->num_rows) {
			$row = $referral->fetch_assoc();
			$status_affiliate = $row['status'];
			$percentage_affiliate = $row['percentage'];
		}
	}

	if ($status == '1') {
		if ($status_order == '1') {
			date_default_timezone_set('America/Sao_Paulo');
			$payment_date = date('Y-m-d H:i:s');
			$sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\', whatsapp_status = \'\' WHERE id = \'' . $pedido_id . '\'';
			$conn->query($sql_ol);
			$sql_pl = 'UPDATE product_list SET pending_numbers = \'' . $updatePending . '\', paid_numbers = \'' . $updatePaid . '\' WHERE id = \'' . $product_id . '\'';
			$conn->query($sql_pl);

			if ($ref) {
				if ($ref) {
					if ($status_affiliate == 1) {
						$value = $total_amount * $percentage_affiliate;
						$value = $value / 100;
						$aff_sql = 'UPDATE referral SET amount_pending = amount_pending + ' . $value . ' WHERE referral_code = ' . $ref;
						$conn->query($aff_sql);
					}
				}
			}

			order_email($_settings->info('email_purchase'), '[' . $_settings->info('name') . '] - Pagamento aprovado', $pedido_id);
		}
	}
}

if (isset($_GET['notify']) == 'gerencianet') {
	$postData = json_decode(file_get_contents('php://input'));
	$enable_pixel = $_settings->info('enable_pixel');
	$facebook_access_token = $_settings->info('facebook_access_token');
	$facebook_pixel_id = $_settings->info('facebook_pixel_id');

	if ($postData) {
		if (isset($postData->evento) && isset($postData->data_criacao)) {
			header('HTTP/1.0 200 OK');
			exit();
		}

		$pixPaymentData = $postData->pix;

		if (empty($pixPaymentData)) {
			exit();
		}
		else {
			$txID = $pixPaymentData[0]->txid;
			$e2eID = $pixPaymentData[0]->endToEndId;
			$qry = $conn->query('SELECT o.status, o.product_id, o.total_amount, o.quantity, c.firstname, c.lastname, c.phone, o.referral_id' . "\r\n\t\t\t\t" . 'FROM order_list o' . "\r\n\t\t\t\t" . 'INNER JOIN customer_list c ON o.customer_id = c.id' . "\r\n\t\t\t\t" . 'WHERE o.txid = \'' . $txID . '\'');

			if (0 < $qry->num_rows) {
				$row = $qry->fetch_assoc();
				$status_order = $row['status'];
				$product_id = $row['product_id'];
				$quantity = $row['quantity'];
				$total_amount = $row['total_amount'];
				$firstname = $row['firstname'];
				$lastname = $row['lastname'];
				$phone = '55' . $row['phone'] . '';
				$ref = $row['referral_id'];
			}

			$product_list = $conn->query("\r\n\t\t\t\t" . 'SELECT pending_numbers, paid_numbers, qty_numbers' . "\r\n\t\t\t\t" . 'FROM product_list' . "\r\n\t\t\t\t" . 'WHERE id = \'' . $product_id . '\'' . "\r\n\t\t\t\t");

			if (0 < $product_list->num_rows) {
				$row = $product_list->fetch_assoc();
				$pendingNumbers = $row['pending_numbers'];
				$updatePending = $pendingNumbers - $quantity;
				$paidNumbers = $row['paid_numbers'];
				$updatePaid = $paidNumbers + $quantity;
				$qty_numbers = $row['qty_numbers'];
			}

			if ($ref) {
				$referral = $conn->query('SELECT * FROM referral WHERE referral_code = \'' . $ref . '\'');

				if (0 < $referral->num_rows) {
					$row = $referral->fetch_assoc();
					$status_affiliate = $row['status'];
					$percentage_affiliate = $row['percentage'];
				}
			}

			if ($status_order == '1') {
				date_default_timezone_set('America/Sao_Paulo');
				$payment_date = date('Y-m-d H:i:s');
				$sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\', whatsapp_status = \'\' WHERE txid = \'' . $txID . '\'';
				$conn->query($sql_ol);
				$sql_pl = 'UPDATE product_list SET pending_numbers = \'' . $updatePending . '\', paid_numbers = \'' . $updatePaid . '\' WHERE id = \'' . $product_id . '\'';
				$conn->query($sql_pl);

				if ($ref) {
					if ($ref) {
						if ($status_affiliate == 1) {
							$value = $total_amount * $percentage_affiliate;
							$value = $value / 100;
							$aff_sql = 'UPDATE referral SET amount_pending = amount_pending + ' . $value . ' WHERE referral_code = ' . $ref;
							$conn->query($aff_sql);
						}
					}
				}

				order_email($_settings->info('email_purchase'), '[' . $_settings->info('name') . '] - Pagamento aprovado', $pedido_id);
				
				// Enviar para Utmify (paid)
				if (function_exists('processPaymentApproved')) {
					processPaymentApproved($pedido_id);
				}
			}
		}
	}
}




?>