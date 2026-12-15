# Release checklist

Before deploying, back up the database separately. Check free space for snapshots, PHP CLI, rsync, flock and GNU coreutils. In cPanel run **Update from Remote**, then **Deploy HEAD Commit**. The release runs migrations automatically. Confirm schema version 5, staff login, public catalog and the next billing job in the dashboard.

If publishing fails after migration, the script attempts to restore managed files only. Database changes persist. Check the deployment log and the private snapshot under `$HOME/.venuxserver-deploy` before retrying. Successful releases prune snapshots older than seven days. Keep deployment state outside the web root.

## Staff access

Only for a new installation or a single initial admin still marked for password change, run in Bash from the deployed site root. Supply 14–72 bytes. Existing configured accounts are left alone.

```bash
read -r -s -p 'Initial password: ' initial_password
printf '\n'
printf '%s\n' "$initial_password" | php cron/first_admin.php
unset initial_password
```

For optional two-factor login, provision a unique random Base32 secret (32 characters) in the authenticator and the web PHP environment variable `VNSERVER_ADMIN_TOTP_<id>` using the numeric staff ID. Use SHA-1, six digits and a 30-second period. Keep secrets outside Git. Verify a fresh login before ending the current session. An empty or missing variable disables the second factor for that account.
