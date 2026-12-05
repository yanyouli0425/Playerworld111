import authRequest from "@/utils/authRequest";

export const sendCode = (data: { mobile: string; template_code: string }) =>
  authRequest.post("/api/sms/send", data);

export const loginByPassword = (data: Record<string, unknown>) =>
  authRequest.post("/api/account/mobileLoginByPassword", data);

export const loginByCode = (data: Record<string, unknown>) =>
  authRequest.post("/api/account/mobileLoginByCode", data);

export const getUserInfo = () =>
  authRequest.get("/api/account/getUserInfo");

export const logout = () => authRequest.post("/api/account/logout");
