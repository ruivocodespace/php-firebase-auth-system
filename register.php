<?php require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['logado']) && $_SESSION['logado'] === true) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Sign Up - System</title>
    <link rel="stylesheet" href="style.css">

    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body>
    <div class="auth-container">
        <h2>Create Account</h2>
        <input type="text" id="nome" placeholder="Full Name">
        <input type="email" id="email" placeholder="Email">
        <input type="password" id="senha" placeholder="Password (min. 8 chars)">

        <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>" style="margin-bottom: 15px; display: flex; justify-content: center;"></div>

        <button class="btn-primary" id="btnCadastrar">Sign Up</button>
        <button class="btn-google" id="btnGoogle">Sign Up with Google</button>
        <p id="msg" class="msg"></p>

        <a href="index.php" class="btn-link">Already have an account? Log In</a>
    </div>

    <script type="module">
        import {
            initializeApp
        } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-app.js";
        import {
            getAuth,
            createUserWithEmailAndPassword,
            sendEmailVerification,
            signOut,
            updateProfile,
            signInWithPopup,
            GoogleAuthProvider
        } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-auth.js";
        import {
            getFirestore,
            doc,
            setDoc,
            serverTimestamp
        } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-firestore.js";

        const app = initializeApp({
            apiKey: "<?php echo FIREBASE_API_KEY; ?>",
            authDomain: "<?php echo FIREBASE_AUTH_DOMAIN; ?>",
            projectId: "<?php echo FIREBASE_PROJECT_ID; ?>"
        });

        const auth = getAuth(app);
        const db = getFirestore(app);
        const provider = new GoogleAuthProvider();

        // FUNÇÃO PARA CRIAR SESSÃO NO PHP APÓS LOGIN COM GOOGLE
        async function criarSessaoPHP(user) {
            try {
                const resposta = await fetch('session.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        uid: user.uid,
                        email: user.email
                    })
                });

                // Verifica se o arquivo PHP existe e não deu erro de servidor
                if (!resposta.ok) {
                    throw new Error(`Erro no servidor PHP: Status ${resposta.status}`);
                }

                const dados = await resposta.json();

                // Verifica se o PHP confirmou que a $_SESSION foi criada
                if (dados.sucesso) {
                    // Redireciona somente após o PHP confirmar que salvou tudo!
                    window.location.href = "dashboard.php";
                } else {
                    throw new Error(dados.erro || "O servidor recusou a criação da sessão.");
                }

            } catch (e) {
                console.error("Erro ao criar sessão no PHP:", e);
                const msg = document.getElementById('msg');
                if (msg) {
                    msg.style.color = "red";
                    msg.innerText = "Erro interno: " + e.message;
                }
            }
        }

        // --- CADASTRO TRADICIONAL (E-MAIL E SENHA) ---
        document.getElementById('btnCadastrar').onclick = async () => {
            const nome = document.getElementById('nome').value;
            const email = document.getElementById('email').value;
            const senha = document.getElementById('senha').value;
            const msg = document.getElementById('msg');

            if (!nome || !email || !senha) return msg.innerText = "Please fill in all fields!";

            const recaptchaResponse = grecaptcha.getResponse();
            if (recaptchaResponse.length === 0) {
                msg.style.color = "orange";
                return msg.innerText = "Please check the 'I'm not a robot' box.";
            }

            msg.style.color = "blue";
            msg.innerText = "Validating security...";

            try {
                // VALIDAÇÃO DO CAPTCHA COM O PHP
                const respostaPHP = await fetch('verificar_captcha.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        token: recaptchaResponse
                    })
                });
                const resultadoCaptcha = await respostaPHP.json();

                if (!resultadoCaptcha.sucesso) {
                    msg.style.color = "red";
                    grecaptcha.reset();
                    return msg.innerText = "Security verification failed.";
                }

                msg.innerText = "Creating account...";

                // CRIA O USUÁRIO NO FIREBASE
                const userCredential = await createUserWithEmailAndPassword(auth, email, senha);
                const user = userCredential.user;

                // SALVA O NOME DO USUÁRIO NO PERFIL DO FIREBASE
                await updateProfile(user, {
                    displayName: nome
                });

                // ENVIA O E-MAIL DE VERIFICAÇÃO
                msg.innerText = "Sending verification email...";
                await sendEmailVerification(user);
                await signOut(auth);

                // REDIRECIONA PARA A PÁGINA DE VERIFICAÇÃO
                msg.style.color = "green";
                msg.innerText = "Success! Redirecting...";
                window.location.href = "verificacao.php?email=" + encodeURIComponent(email);

            } catch (error) {
                msg.style.color = "red";
                grecaptcha.reset();
                if (error.code === 'auth/email-already-in-use') msg.innerText = "Email already registered!";
                else if (error.code === 'auth/weak-password') msg.innerText = "Password too weak!";
                else msg.innerText = "Error: " + error.message;
            }
        };

        // --- CADASTRO / LOGIN COM GOOGLE ---
        document.getElementById('btnGoogle').onclick = async () => {
            const msg = document.getElementById('msg');
            msg.style.color = "blue";
            msg.innerText = "Connecting to Google...";

            try {
                const result = await signInWithPopup(auth, provider);
                const user = result.user;

                msg.innerText = "Configuring your profile...";

                // Salva direto no banco Firestore
                await setDoc(doc(db, "usuarios", user.uid), {
                    nome: user.displayName,
                    email: user.email,
                    provedor: "google",
                    boasVindasEnviado: true,
                    ultimoAcesso: serverTimestamp(),
                    criadoEm: serverTimestamp()
                }, {
                    merge: true
                });

                // AUTENTICA NO PHP E DISPARA O REDIRECIONAMENTO
                msg.style.color = "green";
                msg.innerText = "Account created! Logging in...";
                await criarSessaoPHP(user);

            } catch (error) {
                msg.style.color = "red";
                msg.innerText = "Error connecting to Google: " + error.message;
            }
        };
    </script>
</body>

</html>