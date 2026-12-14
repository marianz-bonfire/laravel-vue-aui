import _ from 'lodash';
import axios from 'axios';

window._ = _;

/**
 * Axios sends the XSRF-TOKEN cookie back as X-XSRF-TOKEN automatically for
 * same-origin requests, so Laravel's CSRF protection works with no extra setup.
 */
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common.Accept = 'application/json';

// Session expired / signed out in another tab: go back to the login page.
axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response && [401, 419].includes(error.response.status)) {
            // The "login" route is always published in window.App.routes (App\Support\FrontendContext).
            window.location.href = `/${window.App.routes.login}`;
        }
        return Promise.reject(error);
    },
);

window.axios = axios;

export default axios;
