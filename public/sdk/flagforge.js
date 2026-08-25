/**
 * FlagForge JS client.
 *
 * A single dependency-free file, no build step required. Drop it in with a
 * <script> tag or import it as an ES module.
 *
 *   <script src="https://your-flagforge-instance.example.com/sdk/flagforge.js"></script>
 *   <script>
 *     const client = new FlagForge.Client({
 *       apiKey: 'ff_...',
 *       baseUrl: 'https://your-flagforge-instance.example.com',
 *     });
 *
 *     const results = await client.evaluate('prod', 'user-42', ['new_checkout', 'beta_banner']);
 *     if (results.new_checkout.value) {
 *       // ...
 *     }
 *   </script>
 *
 * Or as an ES module:
 *
 *   import { Client } from './flagforge.js';
 *   const client = new Client({ apiKey: 'ff_...', baseUrl: '...' });
 */

class FlagForgeError extends Error {
  constructor(message, status, body) {
    super(message);
    this.name = 'FlagForgeError';
    this.status = status;
    this.body = body;
  }
}

class Client {
  /**
   * @param {object} options
   * @param {string} options.apiKey - Project API key (X-API-Key header).
   * @param {string} options.baseUrl - FlagForge instance origin, e.g. "https://flagforge.example.com".
   */
  constructor({ apiKey, baseUrl }) {
    if (!apiKey) throw new Error('FlagForge.Client requires an apiKey.');
    if (!baseUrl) throw new Error('FlagForge.Client requires a baseUrl.');

    this.apiKey = apiKey;
    this.baseUrl = baseUrl.replace(/\/$/, '');
  }

  /**
   * Evaluate a set of flags for a user.
   *
   * @param {string} environment - "dev" | "staging" | "prod".
   * @param {string} userKey - Stable identifier used for rollout hashing.
   * @param {string[]} flags - Flag keys to evaluate.
   * @param {object} [context] - Optional targeting context, e.g. { country, device, app_version }.
   * @returns {Promise<Record<string, {value: any, reason: string}>>}
   */
  async evaluate(environment, userKey, flags, context = {}) {
    const response = await fetch(`${this.baseUrl}/api/v1/evaluate`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': this.apiKey,
      },
      body: JSON.stringify({
        environment,
        flags,
        user: { key: userKey, context },
      }),
    });

    const body = await response.json().catch(() => null);
    if (!response.ok) {
      throw new FlagForgeError(
        body?.error?.message || `FlagForge evaluate failed with status ${response.status}`,
        response.status,
        body
      );
    }

    return body.results;
  }

  /**
   * Fetch the full compiled config (every flag) for a user, as used by
   * client-side bootstrapping. Same shape as evaluate(), but you don't need
   * to know the flag keys up front.
   *
   * @param {string} environment
   * @param {string} userKey
   * @param {object} [context]
   * @returns {Promise<Record<string, {value: any, reason: string}>>}
   */
  async config(environment, userKey, context = {}) {
    const params = new URLSearchParams({ environment, user_key: userKey });
    const response = await fetch(`${this.baseUrl}/api/v1/config?${params}`, {
      method: 'GET',
      headers: { 'X-API-Key': this.apiKey },
    });

    const body = await response.json().catch(() => null);
    if (!response.ok) {
      throw new FlagForgeError(
        body?.error?.message || `FlagForge config failed with status ${response.status}`,
        response.status,
        body
      );
    }

    return body.results;
  }
}

const FlagForge = { Client, FlagForgeError };

if (typeof module !== 'undefined' && module.exports) {
  module.exports = FlagForge;
}
if (typeof window !== 'undefined') {
  window.FlagForge = FlagForge;
}
