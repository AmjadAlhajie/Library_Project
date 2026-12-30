# Authentication API

All paths below are under `/api`. Customer registration and email verification do not issue an access token until verification succeeds.

## Register a customer

`POST /register`

```json
{
  "name": "Example Reader",
  "phone": "0912345678",
  "email": "reader@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

Success (`201`):

```json
{
  "message": "Registration successful. Verification OTP sent.",
  "status": "otp_sent",
  "email": "reader@example.com",
  "expires_in_seconds": 600,
  "resend_available_in_seconds": 60
}
```

Validation errors return `422`. If mail delivery fails, the account remains unverified and the response has `status: "email_delivery_failed"`; no token is issued.

## Verify email

`POST /verify-email-otp`

```json
{
  "email": "reader@example.com",
  "otp": "123456"
}
```

Success (`200`):

```json
{
  "message": "Email verified successfully.",
  "status": "verified",
  "verified": true
}
```

Invalid or expired codes return `422`; exhausted attempts return `429`; an unknown account returns `404`; an already verified email returns `409`.

## Resend OTP

`POST /resend-email-otp`

```json
{
  "email": "reader@example.com"
}
```

Success (`200`) returns `status: "otp_sent"`, `expires_in_seconds: 600`, and `resend_available_in_seconds: 60`. Requests during the cooldown return `429` with `status: "resend_cooldown"` and `retry_after_seconds`.

## Customer login

`POST /login`

```json
{
  "phone": "0912345678",
  "password": "secret123"
}
```

Verified customers receive `200` with `message` and a Sanctum `token`. Invalid credentials return `401`; an unverified email returns `403` with `status: "email_not_verified"` and no token.

## Admin login

`POST /admin/login` uses the separate Admin account store and does not require customer email OTP. Success returns `200` with `message` and a Sanctum `token`; invalid credentials return `401`. Admin API routes require that Admin token.
