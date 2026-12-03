import { apiUrl } from '@/shared/utils/apiBase.js';
import { normalizeAuthToken, refreshAuthToken, resolveAuthToken } from '@/shared/utils/authToken.js';

/**
 * @function buildHeaders
 * @description Builds request headers with the active Clerk token or stored auth token.
 * @param {string|null} token
 * @param {boolean} includeJson
 * @returns {Promise<Record<string, string>>}
 */
// AI MODIFIED: buildHeaders
async function buildHeaders(token, includeJson = false) {
  const headers = {};
  const clerkSession = typeof window === 'undefined' ? null : window.Clerk?.session;
  const bearerToken = typeof clerkSession?.getToken === 'function'
    ? await refreshAuthToken()
    : normalizeAuthToken(token) || await resolveAuthToken();
  if (!bearerToken) {
    throw new Error('Authentication required. Please sign in again.');
  }
  if (includeJson) headers['Content-Type'] = 'application/json';
  headers.Authorization = `Bearer ${bearerToken}`;
  return headers;
}

async function parseResponse(response) {
  const rawText = await response.text().catch(() => '');
  let result = {};

  if (rawText !== '') {
    try {
      result = JSON.parse(rawText);
    } catch {
      result = {};
    }
  }

  if (!response.ok) {
    const fallbackError = rawText
      ? `Request failed with HTTP ${response.status}: ${rawText.slice(0, 180)}`
      : `Request failed with HTTP ${response.status}.`;

    return {
      success: false,
      status: response.status,
      errorType: result.errorType || result.type || '',
      error: result.errorMessage || result.message || fallbackError,
      data: result.data ?? null,
    };
  }
  return {
    success: true,
    data: result.data ?? result,
  };
}

/**
 * @function sendWishlistRequest
 * @description Sends an account request operation and normalizes its response.
 * @param {string} path
 * @param {Object} requestOptions
 * @returns {Promise<Object>}
 */
// AI MODIFIED: sendWishlistRequest
async function sendWishlistRequest(path, { method = 'GET', token, payload } = {}) {
  try {
    const response = await fetch(apiUrl(path), {
      method,
      headers: await buildHeaders(token, payload !== undefined),
      ...(payload !== undefined ? { body: JSON.stringify(payload) } : {}),
    });

    return parseResponse(response);
  } catch (error) {
    return { success: false, error: error.message };
  }
}

/**
 * @function fetchWishlistBlob
 * @description Fetches a protected supporting document as a blob.
 * @param {string} path
 * @param {string|null} token
 * @returns {Promise<Object>}
 */
// AI MODIFIED: fetchWishlistBlob
async function fetchWishlistBlob(path, token) {
  try {
    const response = await fetch(apiUrl(path), {
      method: 'GET',
      headers: await buildHeaders(token, false),
    });

    if (!response.ok) {
      const result = await response.json().catch(() => ({}));
      return {
        success: false,
        status: response.status,
        error: result.errorMessage || result.message || 'Unable to load the supporting document.',
      };
    }

    return {
      success: true,
      data: {
        blob: await response.blob(),
        mimeType: response.headers.get('Content-Type') || 'application/octet-stream',
      },
    };
  } catch (error) {
    return { success: false, error: error.message || 'Unable to load the supporting document.' };
  }
}

export const adminWishlistApi = {
  async getWishlistAccounts(token) {
    return sendWishlistRequest('/api/v1/users/wishlist', { token });
  },

  async getWishlistAccountsByType(token, accountType) {
    return sendWishlistRequest(`/api/v1/users/wishlist/${encodeURIComponent(accountType)}`, { token });
  },

  async sendInvite(accountIdentifier, token, payload = {}) {
    return sendWishlistRequest(`/api/v1/users/${accountIdentifier}/approve`, { method: 'POST', token, payload });
  },

  async resendInvite(accountIdentifier, token, payload = {}) {
    return sendWishlistRequest(`/api/v1/users/${accountIdentifier}/approve`, { method: 'POST', token, payload });
  },

  async denyAccount(accountIdentifier, token, payload = {}) {
    return sendWishlistRequest(`/api/v1/users/${accountIdentifier}/reject`, { method: 'POST', token, payload });
  },

  async deleteAccountRequest(accountIdentifier, token, payload = {}) {
    return sendWishlistRequest(`/api/v1/users/${accountIdentifier}/delete-request`, { method: 'DELETE', token, payload });
  },

  async getSupportingDocumentBlob(accountIdentifier, token) {
    return fetchWishlistBlob(`/api/v1/users/${accountIdentifier}/supporting-document`, token);
  },

  async createAdminAccount(accountPayload, token) {
    return sendWishlistRequest('/api/v1/users/wishlist/admin-accounts', { method: 'POST', token, payload: accountPayload });
  },

  async createUserAccount(accountPayload, token) {
    return sendWishlistRequest('/api/v1/users/wishlist/user-accounts', { method: 'POST', token, payload: accountPayload });
  },

  async createEmployeeAccount(accountPayload, token) {
    return sendWishlistRequest('/api/v1/users/wishlist/employee-accounts', { method: 'POST', token, payload: accountPayload });
  },
};
