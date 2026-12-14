import React, { useEffect, useState } from "react"; //Finally work


function Home() {

const [username, setUsername] = useState("");
const [loading, setLoading] = useState(true);

useEffect(() => {

    fetch("../../Controllers/User/UserController.php?action=getUser", {
        method: "GET",
        credentials: "include"
    })
    .then(response => {
        if (!response.ok) {
            throw new Error("Authentication failed");
        }

        return response.json();
    })
    .then(data => {
        setUsername(data.username);
    })
    .catch(error => {
        console.error(error);
        window.location.href = "/login";
    })
    .finally(() => {
        setLoading(false);
    });

}, []);

const handleLogout = async () => {

    try {

        const response = await fetch(
            "../../Controllers/User/UserController.php?action=logout",
            {
                method: "POST",
                credentials: "include"
            }
        );

        if (response.ok) {
            window.location.href = "/login";
        }

    } catch (error) {
        console.error("Logout failed:", error);
    }
};

if (loading) {
    return <h2>Loading...</h2>;
}

return (
    <div className="home-container">

        <h1>Welcome, {username}</h1>

        <button onClick={handleLogout}>
            Logout
        </button>

    </div>
);

}

export default Home;