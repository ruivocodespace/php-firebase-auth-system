<?php

require_once 'config.php';

if (isset($_SESSION['logado']) && $_SESSION['logado'] === true) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Access - System</title>
    <link rel="stylesheet" href="style.css">

    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body>

    <div class="auth-container">
        <h2>Open System</h2>

        <input type="email" id="email" placeholder="E-mail">
        <input type="password" id="senha" placeholder="Password">

        <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>" style="margin-bottom: 15px; display: flex; justify-content: center;"></div>

        <button class="btn-primary" id="btnLogin">Login</button>
        <button class="btn-google" id="btnGoogle">Login with Google</button>

        <button class="btn-link" id="btnReset" style="width: auto; padding: 5px;">Forgot your password?</button>

        <p id="msg" class="msg"></p>

        <br><br>
        <a href="register.php" class="btn-link">Don't have an account? Register</a>
    </div>

    <script type="module">
        import {
            initializeApp
        } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-app.js";
        import {
            getAuth,
            signInWithEmailAndPassword,
            signInWithPopup,
            GoogleAuthProvider,
            signOut,
            sendPasswordResetEmail
        } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-auth.js";
        import {
            getFirestore,
            doc,
            setDoc,
            getDoc,
            serverTimestamp
        } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-firestore.js";

        // Inicializa o Firebase com as chaves do config.php
        const app = initializeApp({
            apiKey: "<?php echo FIREBASE_API_KEY; ?>",
            authDomain: "<?php echo FIREBASE_AUTH_DOMAIN; ?>",
            projectId: "<?php echo FIREBASE_PROJECT_ID; ?>"
        });

        const auth = getAuth(app);
        const db = getFirestore(app);
        const provider = new GoogleAuthProvider();
        const msg = document.getElementById('msg');

        // Função para avisar o PHP que o login deu certo
        async function criarSessaoPHP(user) {
            await fetch('session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    uid: user.uid,
                    email: user.email
                })
            });
            window.location.href = "dashboard.php";
        }

        // --- LOGIN COM EMAIL, SENHA E CAPTCHA ---
        document.getElementById('btnLogin').onclick = async () => {
            const email = document.getElementById('email').value;
            const senha = document.getElementById('senha').value;

            if (!email || !senha) {
                msg.style.color = "red";
                return msg.innerText = "Insert your e-mail and password to log in.";
            }

            const recaptchaResponse = grecaptcha.getResponse();
            if (recaptchaResponse.length === 0) {
                msg.style.color = "orange";
                return msg.innerText = "Please check the 'I am not a robot' box.";
            }

            msg.innerText = "Validating security...";
            msg.style.color = "blue";

            try {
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

                msg.innerText = "Authenticating...";
                const cred = await signInWithEmailAndPassword(auth, email, senha);
                const user = cred.user;

                if (!user.emailVerified) {
                    await signOut(auth);
                    grecaptcha.reset();
                    msg.style.color = "red";
                    return msg.innerText = "Access Denied! Please verify your email first.";
                }

                msg.innerText = "Preparing your dashboard...";
                const userRef = doc(db, "usuarios", user.uid);
                const docSnap = await getDoc(userRef);

                if (!docSnap.exists()) {
                    await setDoc(userRef, {
                        nome: user.displayName || "User",
                        email: user.email,
                        provedor: "senha",
                        criadoEm: serverTimestamp()
                    });
                }

                await criarSessaoPHP(user);

            } catch (error) {
                console.error(error);
                msg.style.color = "red";
                grecaptcha.reset();

                if (error.code === 'auth/invalid-credential') {
                    msg.innerText = "Invalid username or password.";
                } else {
                    msg.innerText = "Error occurred while logging in: " + error.message;
                }
            }
        };

        // --- LOGIN COM GOOGLE ---
        document.getElementById('btnGoogle').onclick = async () => {
            try {
                const result = await signInWithPopup(auth, provider);
                const user = result.user;

                await setDoc(doc(db, "usuarios", user.uid), {
                    nome: user.displayName,
                    email: user.email,
                    provedor: "google",
                    ultimoAcesso: serverTimestamp()
                }, {
                    merge: true
                });

                await criarSessaoPHP(user);
            } catch (error) {
                msg.style.color = "red";
                msg.innerText = "Error occurred while logging in with Google.";
            }
        };

        // --- RECUPERAR SENHA ---
        document.getElementById('btnReset').onclick = async () => {
            const email = document.getElementById('email').value;

            if (!email) {
                msg.style.color = "orange";
                return msg.innerText = "Please enter your email in the field above first!";
            }

            msg.innerText = "Sending email...";
            msg.style.color = "blue";

            try {
                await sendPasswordResetEmail(auth, email);
                msg.style.color = "green";
                msg.innerText = "Reset email sent! Please check your inbox.";
            } catch (error) {
                msg.style.color = "red";
                if (error.code === 'auth/user-not-found') {
                    msg.innerText = "This email is not registered.";
                } else {
                    msg.innerText = "Error: " + error.message;
                }
            }
        };
    </script>
</body>

</html>