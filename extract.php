<?php
function extract_contacts(string $text): array {
  $phone = null;
  if (preg_match('/(?:(?:\+?84|0)(?:3|5|7|8|9)\d{8})\b/', preg_replace('/\D+/', '', preg_replace('/\s+/', '', $text)), $m)) {
    $p = $m[0];
    // Chuẩn hoá về 0xxxxxxxxx
    if (str_starts_with($p,'84')) $p = '0'.substr($p,2);
    if (str_starts_with($p,'+84')) $p = '0'.substr($p,3);
    $phone = $p;
  }

  // Email
  $email = null;
  if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $m)) {
    $email = $m[0];
  }

  // Địa chỉ (heuristic: có “số/đường/phường/thành phố…”)
  $addr = null;
  $addrKeywords = '(số\s*\d+\w*|đường|phố|phường|thành phố|tp\.)';
  if (preg_match('/(?:'.$addrKeywords.')(?:.*?)(?:'.$addrKeywords.')?/iu', $text, $m)) {
    $addr = trim($m[0]);
  }

  return ['phone'=>$phone,'email'=>$email,'address'=>$addr];
}
