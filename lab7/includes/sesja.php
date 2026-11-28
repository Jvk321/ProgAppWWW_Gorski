<?php
$czyHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] != "off";

session_set_cookie_params([
    "path" => "/",
    "secure" => $czyHttps,
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

function PobierzTokenCsrf(){
    if(!isset($_SESSION["csrf_admin"])){
        $_SESSION["csrf_admin"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_admin"];
}

function SprawdzTokenCsrf($token){
    if(!is_string($token) || !isset($_SESSION["csrf_admin"]) ||
        !hash_equals($_SESSION["csrf_admin"], $token)){
        http_response_code(403);
        exit("Nieprawidłowy token formularza.");
    }
}
