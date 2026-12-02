<?php
$queryParameters = [];
foreach (['action', 'symbol', 'timeFrame', 'slot'] as $parameter) {
    if (isset($_GET[$parameter]) && is_scalar($_GET[$parameter])) {
        $queryParameters[$parameter] = (string) $_GET[$parameter];
    }
}
$query = $queryParameters === [] ? '' : '?' . http_build_query($queryParameters, '', '&', PHP_QUERY_RFC3986);
header('Location: public/index.php' . $query, true, 302);
exit;
