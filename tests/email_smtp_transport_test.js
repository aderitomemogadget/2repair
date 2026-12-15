// Local SMTP fixture only. No private config, remote mail server or real email.
const net = require('net');
const {spawn} = require('child_process');
const path = require('path');
const assert = require('assert');
const php = process.env.PHP_BINARY || 'C:/xampp/php/php.exe';
async function check(rejectAuth) {
    let message = '', authenticated = false;
    const server = net.createServer(socket => {
        socket.setEncoding('utf8');
        socket.write('220 localhost SMTP test\r\n');
        let buffer = '', inData = false, authStage = 0;
        socket.on('data', chunk => {
            buffer += chunk;
            while (buffer.includes('\r\n')) {
                const end = buffer.indexOf('\r\n'), line = buffer.slice(0, end);
                buffer = buffer.slice(end + 2);
                if (inData) {
                    if (line === '.') { inData = false; socket.write('250 2.0.0 accepted locally\r\n'); }
                    else message += line + '\r\n';
                } else if (authStage === 1) { authStage = 2; socket.write('334 UGFzc3dvcmQ6\r\n'); }
                else if (authStage === 2) { authStage = 0; authenticated = !rejectAuth; socket.write(rejectAuth ? '535 5.7.8 Authentication rejected\r\n' : '235 2.7.0 Authenticated\r\n'); }
                else if (/^EHLO/.test(line)) socket.write('250-localhost\r\n250 AUTH LOGIN\r\n');
                else if (/^AUTH LOGIN/.test(line)) { authStage = 1; socket.write('334 VXNlcm5hbWU6\r\n'); }
                else if (/^(MAIL FROM|RCPT TO|RSET)/.test(line)) socket.write('250 OK\r\n');
                else if (line === 'DATA') { inData = true; socket.write('354 End with dot\r\n'); }
                else if (line === 'QUIT') socket.end('221 Bye\r\n');
                else socket.write('500 Unexpected command\r\n');
            }
        });
    });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const port = server.address().port;
    const emailFile = path.join(__dirname, '../core/email.php').replace(/\\/g, '/');
    const code = `require '${emailFile}';
        $GLOBALS['Default_SMTP']='127.0.0.1';$GLOBALS['Default_SMTP_login']='fixture-user';
        $GLOBALS['Default_SMTP_pass']='fixture-password';$GLOBALS['Default_SMTP_Email']='sender@example.invalid';
        $GLOBALS['Default_SMTP_Porta']=${port};$GLOBALS['Default_SMTP_Secure']='';
        $ok=email_smtp_enviar('recipient@example.invalid','Teste UTF-8','<p>Diagnóstico de email.</p>');
        echo $ok ? 'SENT' : 'FAILED';`;
    try {
        const result = await new Promise((resolve, reject) => {
            const child = spawn(php, ['-r', code]);
            let stdout = '', stderr = '';
            child.stdout.on('data', data => { stdout += data; });
            child.stderr.on('data', data => { stderr += data; });
            child.on('error', reject);
            child.on('close', status => resolve({status, stdout, stderr}));
        });
        assert.strictEqual(result.status, 0, result.stderr);
        assert.strictEqual(result.stdout, rejectAuth ? 'FAILED' : 'SENT', result.stderr);
        if (!rejectAuth) {
            assert(authenticated);
            assert(message.includes('Content-Type: text/html; charset=UTF-8'));
            assert(message.includes('recipient@example.invalid'));
        } else {
            assert(!message, 'Failed authentication must not deliver DATA');
            assert(!result.stderr.includes('fixture-password'), 'Error log does not expose password');
        }
    } finally { await new Promise(resolve => server.close(resolve)); }
}
(async () => {
    await check(false);
    await check(true);
    console.log('OK: PHP 8, authenticated SMTP, UTF-8 HTML, authentication failure and password privacy (local fixture).');
})().catch(error => { console.error(error); process.exitCode = 1; });
