<?php

namespace App;
use Illuminate\Support\Facades\Crypt;
class Criptografia
{
	public static $base = "0123456789BCDFGHJKLMNPQRSTVWXYZbcdfghjklmnpqrstvwxyz!^*()_-~',"; // Removed AEIOUaeiou to avoid accidental swearing

	public function Encode($string,$key)
	{
		$encrypter = new \Illuminate\Encryption\Encrypter( $key, \Config::get( 'app.cipher' ) );
		$stringCrypt = $encrypter->encrypt( $string );
		//$decrypted = $encrypter->decrypt( $stringCrypt );
		return $stringCrypt;
	}

	public function Decode($string)
	{
		$output = false;
		$encrypt_method = "AES-256-CBC";
		$secret_key = '@745G4B';
		$secret_iv = '4L3!4';

		// hash
		$key = hash('sha256', $secret_key);

		// iv - encrypt method AES-256-CBC expects 16 bytes - else you will get a warning
		$iv = substr(hash('sha256', $secret_iv), 0, 16);

		$output = openssl_decrypt(base64_decode($string), $encrypt_method, $key, 0, $iv);

		return $output;
	}
}
?>
