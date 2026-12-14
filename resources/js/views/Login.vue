<template>
    <div class="login">
        <div class="login-container">
            <div class="login-logo">
                <img src="/images/logo.png" alt="Logo">
            </div>
            <va-form ref="form" type="vertical" @submit.native.prevent="proceedLogin">
                <va-form-item>
                    <va-alert :type="alert.type" :title="alert.title">
                        <p>{{ alert.message }}</p>
                    </va-alert>
                </va-form-item>

                <va-form-item need>
                    <va-input icon="user" name="username" autocomplete="username" :placeholder="$t('label.enter_username_or_email')"
                        v-model="form.username" @keyup.enter="proceedLogin"
                        :rules="[{ type: 'required', tip: 'Username is required' }]" clearable />
                </va-form-item>
                <va-form-item need>
                    <va-input icon="lock" name="password" type="password" autocomplete="current-password" :placeholder="$t('label.enter_password')"
                        v-model="form.password" @keyup.enter="proceedLogin"
                        :rules="[{ type: 'required', tip: 'Password is required' }]" />
                </va-form-item>
                <va-form-item>
                    <Checkbox :checked="form.remember" @input="form.remember = $event">{{ $t('label.remember_me') }}</Checkbox>
                </va-form-item>
                <va-form-item>
                    <va-button class="login-button" type="primary" :loading="loading" @click="proceedLogin">
                        {{ $t('label.login') }}
                    </va-button>
                </va-form-item>
                <va-form-item v-if="demo">
                    <span class="terms-policy muted">
                        Demo account: <strong>{{ demo.username }}</strong> / <strong>{{ demo.password }}</strong>
                        <a href="#" @click.prevent="useDemo">use it</a>
                    </span>
                </va-form-item>
            </va-form>
        </div>
    </div>
</template>

<script>
import api from '../api';
import { errorMessage } from '../utils/format';

const DEFAULT_ALERT = {
    type: 'info',
    title: 'Login Information',
    message: 'Enter your username or e-mail and password to sign in.',
};

export default {
    data() {
        return {
            form: {
                username: '',
                password: '',
                remember: false,
            },
            loading: false,
            alert: { ...DEFAULT_ALERT },
            /** Seeded demo credentials (config/app.php "demo"), present only when APP_DEMO=true. */
            demo: (window.App && window.App.demo) || null,
        };
    },
    methods: {
        useDemo() {
            this.form.username = this.demo.username;
            this.form.password = this.demo.password;
        },
        proceedLogin() {
            if (this.loading) return;
            this.$refs.form.validateFields(async (result) => {
                if (!result.isvalid) return;
                this.loading = true;
                this.alert = { ...DEFAULT_ALERT };
                try {
                    const { redirect } = await api.auth.login(this.form);
                    this.notification.success({ message: 'You have successfully signed in.', duration: 1500 });
                    window.location.href = redirect;
                } catch (e) {
                    this.alert = { type: 'danger', title: 'Login Error', message: errorMessage(e) };
                    this.loading = false;
                }
            });
        },
    },
};
</script>
<style lang="scss">
@import "@sass/variables";

body.login {
    overflow: auto !important;
    background: url("/images/cdis-duty-bg.jpg") no-repeat center center fixed;
    -webkit-background-size: cover;
    -moz-background-size: cover;
    -o-background-size: cover;
    background-size: cover;

    #app {
        justify-content: center;
    }

    .login {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
    }

    .login-container {
        width: 350px;
        margin-top: 20px;
        padding: 15px;
        //background-color: $white;
        background-color: $white;
        border-radius: 10px;
    }

    .login-logo {
        display: flex;
        justify-content: center;

        img {
            width: 70px;
        }
    }

    .login-button {
        width: 100%;
    }

    .login-toggle-eye {
        cursor: pointer;
    }
    .terms-policy {
        font-size: 0.8em;
    }
}
</style>