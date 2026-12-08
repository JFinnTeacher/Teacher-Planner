# One-time server setup (YunoHost, My Webapp `my_webapp__2`)

Run these once, over SSH as the YunoHost admin. After this, updates happen from the **Update app** button on the app's **About → App updates** page (it runs `git pull` inside `repo/`).

## Resulting layout on the server

```
/var/www/my_webapp__2/        (owned by root: needed for the SFTP lock-in)
├── .deploy/                  read-only GitHub deploy key (never in git)
├── repo/                     git clone of this repo, owned by my_webapp__2
│   ├── www/                  public web root
│   ├── app/                  PHP code
│   └── data/                 SQLite database (git-ignored, never touched by pulls)
├── www -> repo/www           symlink, so YunoHost's nginx serves repo/www
└── www.orig/                 My Webapp's original www folder (kept just in case)
```

The repo's other files (CLAUDE.md, claude-memory/, reference/) sit in `repo/` but outside `www/`, so the web can't reach them.

## Steps

### 1. Set two shortcuts for this SSH session
```bash
APP=my_webapp__2
D=/var/www/$APP
```

### 2. Make a deploy key for the app user
```bash
sudo mkdir $D/.deploy
sudo chown $APP: $D/.deploy
sudo chmod 700 $D/.deploy
sudo -u $APP ssh-keygen -t ed25519 -N "" -C "teacher-planner-server" -f $D/.deploy/id_ed25519
sudo cat $D/.deploy/id_ed25519.pub
```
Copy the line that `cat` prints. On GitHub, open **JFinnTeacher/Teacher-Planner → Settings → Deploy keys → Add deploy key**. Name it `YunoHost server`, paste the line and **leave "Allow write access" unticked**.

### 3. Clone the repo
```bash
SSHCMD="ssh -i $D/.deploy/id_ed25519 -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new -o UserKnownHostsFile=$D/.deploy/known_hosts"
sudo mkdir $D/repo
sudo chown $APP: $D/repo
sudo -u $APP env GIT_SSH_COMMAND="$SSHCMD" git clone git@github.com:JFinnTeacher/Teacher-Planner.git $D/repo
sudo -u $APP git -C $D/repo config core.sshCommand "$SSHCMD"
sudo -u $APP mkdir -p $D/repo/data
sudo chmod 700 $D/repo/data
```

### 4. Point the web root at the repo
```bash
sudo mv $D/www $D/www.orig
sudo ln -s repo/www $D/www
```

### 5. Check it worked
```bash
sudo -u $APP git -C $D/repo pull --ff-only     # should say "Already up to date."
ls -l $D                                       # www should show "www -> repo/www"
```
Then open `https://bawnaree.nohost.me/` (plus the path you chose for My Webapp) and go to **About → App updates**. It should show the live commit, matching your latest commit on GitHub. Press **Check for updates**: "Already up to date" means the deploy key and git are working.

## Later

- **After a YunoHost upgrade of My Webapp,** check that the site still loads and that `ls -l $D` still shows the `www -> repo/www` symlink. If the upgrade recreated `www/`, redo step 4.
- **Backups:** the database is `repo/data/planner.sqlite`. It lives only on the server, so include My Webapp in YunoHost backups. The app will also get a "download backup" button.
- **To undo everything:** `sudo rm $D/www && sudo mv $D/www.orig $D/www`, then delete the deploy key on GitHub.
