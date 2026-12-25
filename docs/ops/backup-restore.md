# Backups and restore

## What is backed up

Only the PostgreSQL database. The app container keeps no files of its own:
the code comes from GitHub, and lessons, accounts, child profiles and **audio clips**
live in the database (audio bytes in the `media_contents` table).

The container keeps a disk copy of each clip in `storage/app/audio-cache/`
for fast playback. It is throwaway: a new container rebuilds each file from
the database on its first play. Don't back it up.

## How backups run

- Coolify runs `pg_dump --format=custom` on the PostgreSQL resource every
  night at 03:00 server time.
- It keeps 7 backups on the server and 30 in the off-site bucket
  (Backblaze B2 or Cloudflare R2).
- The bucket key can reach only that one bucket.
- The backup files are `.dmp` files (pg_dump custom format), restored with
  `pg_restore`.

Check in Coolify, on the database's **Backups** tab, that the last run says
success, and in the bucket that today's file exists. Do this weekly until
alerts exist.

## Restore drill (do it monthly, and after any change to backups)

The drill never touches the live database. It restores into a second
database, `shishupath_restore`, on the same PostgreSQL server, compares, and
drops it.

1. **Freeze content.** Don't edit lessons during the drill. Otherwise the live
   site moves on from the backup, and the reports differ for a harmless
   reason.
2. **Run a backup now.** On the database's Backups tab, choose "Backup Now"
   and wait for success.
3. **Get the newest file from the bucket, not from the server.** This proves
   the off-site copy works.
   - Download it in the B2 or R2 web dashboard.
   - Copy it to the server: `scp <FILE>.dmp root@<SERVER_IP>:/root/drill/`
4. **Restore it into a new database:**

   ```sh
   DB=$(docker ps --format '{{.Names}}' | grep <DB_UUID>)
   docker exec "$DB" createdb -U shishupath shishupath_restore
   docker exec -i "$DB" pg_restore --no-acl --no-owner -U shishupath -d shishupath_restore < /root/drill/<FILE>.dmp
   ```

5. **Compare the reports:**

   ```sh
   APP=$(docker ps --format '{{.Names}}' | grep <APP_UUID>)
   docker exec "$APP" php artisan shishupath:content-report > /root/drill/live.txt
   docker exec "$APP" php artisan shishupath:content-report --database=restore > /root/drill/restore.txt
   diff /root/drill/live.txt /root/drill/restore.txt && echo "REPORTS MATCH"
   ```

   - The report shows only counts, the newest publish time, the newest
     migration and a fingerprint of all published lessons and audio files.
     It has no names and no emails.
   - "REPORTS MATCH" means the backup holds the same content as the live
     site.

6. **Clean up:**

   ```sh
   docker exec "$DB" dropdb -U shishupath shishupath_restore
   rm -r /root/drill
   ```

7. **Log it** in [restore-drills.md](restore-drills.md).

## Restoring for real (the live database is lost or broken)

1. Take a Contabo snapshot first, if the server still runs.
2. Stop the app in Coolify, so nothing writes during the restore.
3. Restore the newest good backup over the live database:
   - Use Coolify's import on the database's page, or run step 4 above with
     `-d shishupath --clean --if-exists` in place of `-d shishupath_restore`.
4. Start the app. On start it runs any newer migrations.
5. Run `shishupath:content-report`, and check the counts look right.
6. Write what happened in [restore-drills.md](restore-drills.md).
