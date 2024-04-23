<?php
// from definitions.php
// CONTACT_MOBILE = 1
// CONTACT_EMAIL = 8
// CCONSENT_INVOICENOTICE = 2
// CCONSENT_MAILINGNOTICE = 3
// CCONSENT_EINVOICE = 4
// CCONSENT_SMSNOTICE = 8
// CONTACT_DISABLED = 16384

// Sprawdź, czy każda stała jest zdefiniowana
$requiredConstants = [
  'CONTACT_MOBILE',
  'CONTACT_EMAIL',
  'CCONSENT_INVOICENOTICE',
  'CCONSENT_MAILINGNOTICE',
  'CCONSENT_EINVOICE',
  'CCONSENT_SMSNOTICE',
  'CONTACT_DISABLED'
];

foreach ($requiredConstants as $constant) {
  if (!defined($constant)) {
    error_log("Stała {$constant} nie jest zdefiniowana.");
    exit("Błąd: Stała {$constant} nie jest zdefiniowana.");
  }
}

$validActions = ['update_email', 'update_mobile', 'update_email_all', 'update_mobile_all'];

if (isset($_GET['action'], $_GET['id'], $_GET['is_sure']) && in_array($_GET['action'], $validActions)) {
  $action = $_GET['action'];
  $customerId = intval($_GET['id']); 

  if ($action === 'update_email') {
    update_customer_email_consents($customerId);
  } elseif ($action === 'update_email_all') {
    update_all_customers_without_email_consents();
  } elseif ($action === 'update_mobile') {
    update_customer_mobile_consents($customerId);
  } elseif ($action === 'update_mobile_all') {
    update_all_customers_without_mobile_consents();
  }
} else {
  error_log("Niepoprawne dane wejściowe lub nieznana akcja");
}

function update_all_customers_without_email_consents()
{
  $customersWithoutEmail = get_customers_without_email();

  if (!empty($customersWithoutEmail)) {
    foreach ($customersWithoutEmail as $customer) {
      if (isset($customer['id'])) {
        $customerId = intval($customer['id']);
        update_customer_email_consents($customerId);
      } else {
        error_log("Brak identyfikatora klienta w rekordzie");
      }
    }
  } else {
    error_log("Brak klientów bez zgody e-mail");
  }
}

function update_all_customers_without_mobile_consents()
{
  $customersWithoutMobile = get_customers_without_mobile();

  if (!empty($customersWithoutMobile)) {
    foreach ($customersWithoutMobile as $customer) {
      if (isset($customer['id'])) {
        $customerId = intval($customer['id']);
        update_customer_mobile_consents($customerId);
      } else {
        error_log("Brak identyfikatora klienta w rekordzie");
      }
    }
  } else {
    error_log("Brak klientów bez zgody na mobilny kontakt");
  }
}

function update_customer_consents($customerid, $types)
{
  if (empty($types)) {
    return false; 
  }

  $db = LMSDB::getInstance();

  if ($db === null) {
    error_log("Nie można uzyskać instancji LMSDB");
    return false;
  }

  $placeholders = implode(',', array_fill(0, count($types), '?'));

  $query = "DELETE FROM customerconsents 
    WHERE customerid = ? 
    AND type IN ($placeholders)";

  $parameters = array_merge([$customerid], $types);

  try {
    $result = $db->Execute($query, $parameters);
    return $result;
  } catch (Exception $e) {
    error_log("Błąd podczas wykonywania zapytania: " . $e->getMessage());
    return false;
  }
}

function update_customer_email_consents($customerid)
{
  $emailConsentTypes = [CCONSENT_INVOICENOTICE, CCONSENT_MAILINGNOTICE, CCONSENT_EINVOICE];
  return update_customer_consents($customerid, $emailConsentTypes);
}

function update_customer_mobile_consents($customerid)
{
  $mobileConsentTypes = [CCONSENT_SMSNOTICE];
  return update_customer_consents($customerid, $mobileConsentTypes);
}

function get_customers_by_contact_type($contactTypeMask, $contactTypeValue, $consentConditions, $groupByColumns)
{
  $db = LMSDB::getInstance();

  if ($db === null) {
    error_log("Nie można uzyskać instancji LMSDB");
    return [];
  }

  try {
    $query = "
        SELECT 
            c.id, 
            c.lastname, 
            c.name, 
            " . implode(", ", $groupByColumns) . "
        FROM customers c
        LEFT JOIN customercontacts cc ON c.id = cc.customerid
        LEFT JOIN customerconsentview cv ON c.id = cv.customerid
        WHERE c.deleted = 0
        AND (cc.type IS NULL OR NOT EXISTS (
            SELECT 1
            FROM customercontacts
            WHERE customerid = c.id AND (customercontacts.type & ? ) = ?
        ))
        AND (" . implode(" OR ", $consentConditions) . ")
        GROUP BY c.id, " . implode(", ", $groupByColumns);

    $parameters = [$contactTypeMask, $contactTypeValue];

    $result = $db->GetAll($query, $parameters);
    return $result;
  } catch (Exception $e) {
    error_log("Błąd podczas pobierania danych: " . $e->getMessage());
    return [];
  }
}

function get_customers_without_email()
{
  $consentConditions = [
    "cv.invoicenotice = 1",
    "cv.mailingnotice = 1",
    "cv.einvoice = 1",
  ];

  $groupByColumns = ["cv.invoicenotice", "cv.mailingnotice", "cv.einvoice"];

  return get_customers_by_contact_type(
    CONTACT_EMAIL | CONTACT_DISABLED, // Maska dla e-mail
    CONTACT_EMAIL, // Wartość dla e-maila do faktur
    $consentConditions,
    $groupByColumns
  );
}

function get_customers_without_mobile()
{
  $consentConditions = ["cv.smsnotice = 1"];
  $groupByColumns = ["cv.smsnotice"];

  return get_customers_by_contact_type(
    CONTACT_MOBILE | CONTACT_DISABLED, // Maska dla telefonu
    CONTACT_MOBILE, // Wartość dla telefonu do faktur
    $consentConditions,
    $groupByColumns
  );
}

$customersWithoutEmail = get_customers_without_email();
$customersWithoutMobile = get_customers_without_mobile();

$SMARTY->assign('customers_without_email', $customersWithoutEmail);
$SMARTY->assign('customers_without_mobile', $customersWithoutMobile);

try {
  $SMARTY->display('consentschecker.html');
} catch (Exception $e) {
  error_log("Błąd podczas wyświetlania szablonu: " . $e->getMessage());
}
