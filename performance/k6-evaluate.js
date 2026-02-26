import http from "k6/http";
import { check, sleep } from "k6";

export const options = {
  vus: 20,
  duration: "60s",
  thresholds: {
    http_req_failed: ["rate<0.01"],
    http_req_duration: ["p(95)<50"],
  },
};

const BASE_URL = __ENV.FLAGFORGE_BASE_URL || "http://127.0.0.1:8000";
const API_KEY = __ENV.FLAGFORGE_API_KEY || "";
const ENVIRONMENT = __ENV.FLAGFORGE_ENV || "prod";

if (!API_KEY) {
  throw new Error("Set FLAGFORGE_API_KEY before running k6.");
}

export default function () {
  const payload = JSON.stringify({
    environment: ENVIRONMENT,
    user: { key: `k6-user-${__VU}-${__ITER}` },
    flags: ["new_checkout", "search_v2", "special_banner"],
  });

  const response = http.post(`${BASE_URL}/api/v1/evaluate`, payload, {
    headers: {
      "Content-Type": "application/json",
      "X-API-Key": API_KEY,
    },
  });

  check(response, {
    "status is 200": (r) => r.status === 200,
    "has results": (r) => !!r.json("results"),
  });

  sleep(0.1);
}
