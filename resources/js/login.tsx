import React from "react";
import { createRoot } from "react-dom/client";
import LoginHeroDarin from "./components/LoginHeroDarin";

const el = document.getElementById("login-root");

if (el) {
    const props = JSON.parse(el.dataset.props || "{}");
    createRoot(el).render(<LoginHeroDarin {...props} />);
}
