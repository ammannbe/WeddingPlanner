# Betrieb und Pflege

## Konfiguration

Geheimnisse liegen ausschliesslich in der nicht versionierten `.env`. Veränderliche Inhalte werden in `content_settings` gespeichert. Dazu gehören insbesondere Namen, Zeitpunkte, Orte, Kontakt- und Zahlungsangaben, private Foto-Links sowie der Zahlungs-QR-Code.

Gästelisten werden direkt in den Tabellen `guest_groups` und `guests` gepflegt und niemals als Quelldatei eingecheckt.

## Geschützte Inhalte

- Das DocumentRoot ist `web/`.
- `.env`, Anwendungscode, Datenbankschema, Logs und Menü-PDF liegen ausserhalb davon.
- Menü-PDF und Zahlungs-QR-Code werden nur über geschützte Anwendungsrouten ausgeliefert.
- Personenbezogene RSVP-, Allergen-, Reservations- und Pinnwanddaten können zu einem in der Datenbank konfigurierten Zeitpunkt automatisch gelöscht werden.

## Automatisches Deployment

Der Workflow `.forgejo/workflows/deploy.yml` führt bei jedem Push auf `main` `npm ci` und `npm test` aus. Anschliessend führt er im bestehenden Checkout auf dem Webserver `git pull --ff-only` aus. Node.js und Composer werden auf dem Webserver nicht benötigt.

Der Deployment-Pfad muss ein Checkout des Repositorys auf `main` sein und eigenen Lesezugriff auf das Git-Repository besitzen. Benötigte Forgejo-Werte:

- Secret `SSH_KEY`: privater Deployment-Schlüssel für das Webhosting
- Variable `SSH_HOST`: SSH-Hostname
- Variable `SSH_FINGERPRINT`: erwarteter Ed25519-Hostfingerprint im Format `SHA256:…`
- Variable `SSH_USER`: SSH-Benutzername
- Variable `DEPLOY_PATH`: absoluter Pfad der Projektwurzel
- Optionale Variable `PRIMARY_SITE_URL`: öffentlich prüfbare URL nach erfolgreichem Deployment

Die Hostschlüsselprüfung vergleicht den per `ssh-keyscan` erhaltenen Ed25519-Schlüssel mit `SSH_FINGERPRINT`, bevor er in `known_hosts` übernommen wird.
