"""Exercise the Windows launcher only inside a disposable project and database."""
import os
from pathlib import Path
import secrets
import shutil
import subprocess
import tempfile

project = Path(__file__).resolve().parents[2]
xampp = Path(os.environ.get('XAMPP_HOME', 'C:/xampp'))
name = 'pk_reset_fixture_' + secrets.token_hex(6) + '_test'
mysql = [xampp / 'mysql/bin/mysql.exe', '-uroot', '-N']


def query(statement):
    return subprocess.check_output(mysql + [name, '-e', statement], text=True).strip()


def launch(text, success=True):
    result = subprocess.run([root / 'tools/PK-DCS-Reset.exe'], input=text + '\n', env=env,
                            capture_output=True, text=True, timeout=90, cwd=root)
    assert (result.returncode == 0) == success, result.stdout + result.stderr
    return result.stdout + result.stderr


with tempfile.TemporaryDirectory(prefix='PK reset test ') as temp:
    root = Path(temp)
    env = dict(os.environ, DB_DATABASE=name, DB_USERNAME='root', DB_PASSWORD='', PK_TEST_DB='1',
               DB_HOST='127.0.0.1', DB_PORT='3306', PK_BACKUP_DIR=str(root / 'storage/backups'),
               PK_BACKUP_PASSWORD=secrets.token_hex(16), PK_BACKUP_SIGNING_KEY=secrets.token_hex(32))
    for file in ['tools/reset.php', 'tools/PK-DCS-Reset.exe', 'tools/create_admin.php',
                 'application/config/database.php', 'application/services/backup/backup_service.php',
                 'database/pk_dts.sql', 'tools/backup.php']:
        (root / file).parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(project / file, root / file)
    folders = [root / 'storage' / part for part in ('documents', 'audit', 'previews', 'sessions')]
    for folder in folders:
        folder.mkdir(parents=True)
        (folder / 'sample').write_text('original')
    subprocess.run(mysql + ['-e', 'CREATE DATABASE ' + name + ' CHARACTER SET utf8mb4'], check=True)
    try:
        subprocess.run(mysql + [name], input=(root / 'database/pk_dts.sql').read_bytes(), check=True)
        confirm = 'RESET ' + name
        assert 'active admin' in launch(confirm, False)
        subprocess.run([xampp / 'php/php.exe', root / 'tools/create_admin.php', 'admin'], env=env,
                       input='Test\nUser\nAdministrator\n' + secrets.token_hex(12) + '\n', text=True, check=True)
        query("SET FOREIGN_KEY_CHECKS=0; UPDATE users SET id=15; UPDATE user_roles SET user_id=15; "
              "UPDATE workflows SET created_by=15; UPDATE workflow_versions SET created_by=15; "
              "SET FOREIGN_KEY_CHECKS=1; INSERT INTO users "
              "(username,first_name,last_name,position_title,role_id,password_hash) "
              "VALUES ('other','Other','User','Staff',5,'!'); UPDATE settings SET version=88")
        password = query("SELECT password_hash FROM users WHERE username='admin'")
        assert 'Cancelled' in launch('')
        nested = folders[2] / 'unexpected'
        nested.mkdir()
        assert 'Unexpected entry' in launch(confirm, False)
        assert query('SELECT COUNT(*) FROM users') == '2'
        assert all((folder / 'sample').is_file() for folder in folders)
        nested.rmdir()
        assert 'Reset complete' in launch(confirm)
        assert query('SELECT username FROM users') == 'admin'
        assert query('SELECT password_hash FROM users') == password
        assert query('SELECT MAX(version) FROM settings') == '1'
        assert query('SELECT COUNT(*) FROM workflows WHERE active=1') == '17'
        assert all(not list(folder.iterdir()) for folder in folders)
        snapshot = max((root / 'storage/backups').glob('pk-dts-recovery-*.zip'), key=os.path.getmtime)
        subprocess.run([xampp / 'php/php.exe', root / 'tools/backup.php', 'restore', snapshot.name, '--confirm'],
                       env=env, check=True)
        assert query('SELECT COUNT(*) FROM users') == '2'
        assert (folders[0] / 'sample').read_text() == 'original'
        print('Windows reset, cancellation, rollback and recovery passed.')
    finally:
        subprocess.run(mysql + ['-e', 'DROP DATABASE ' + name], check=True)
