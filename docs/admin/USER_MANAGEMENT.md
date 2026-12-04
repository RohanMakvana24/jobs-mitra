# User management

The student and administrator directories operate on the existing accounts and roles tables. Search and filtering are paginated on the server. Sensitive status and privilege changes require explicit confirmation and produce audit records. Student details show only operationally relevant profile and activity data.

Privilege changes use the existing permission relationships. Protect the final active, verified Super Admin and prevent self-suspension and unsafe self-demotion. Administrative ownership checks live in Laravel. Privileged-account MFA, HTTPS and monitored mail delivery are production requirements. Per-device session listing and revocation require the database session driver.

If an active invitation is missing, an authorized administrator can resend the setup and verification messages from the unverified account detail page. Delivery status is separate for each message.
