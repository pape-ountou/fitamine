import { useEffect, useState } from "react";

import Connexion from "./components/Connexion";
import AccepterInvitation from "./components/AccepterInvitation";
import Accueil from "./components/Accueil";
import ImportAdherents from "./components/ImportAdherents";

import { apiGet, apiPost } from "./services/api";

import "./App.css";

function App() {
  const [page, setPage] = useState(window.location.pathname);
  const [utilisateur, setUtilisateur] = useState(null);
  const [verification, setVerification] = useState(true);

  const naviguer = (nouvellePage) => {
    window.history.pushState({}, "", nouvellePage);
    setPage(nouvellePage);
  };

  // Gérer les boutons précédent et suivant du navigateur
  useEffect(() => {
    const actualiserPage = () => {
      setPage(window.location.pathname);
    };

    window.addEventListener("popstate", actualiserPage);

    return () => {
      window.removeEventListener("popstate", actualiserPage);
    };
  }, []);

  // Vérifier si l'utilisateur possède une session active
  useEffect(() => {
    if (page === "/invitation/accept") {
      setVerification(false);
      return;
    }

    let actif = true;

    const verifierConnexion = async () => {
      setVerification(true);

      try {
        const resultat = await apiGet("/api/moi");

        if (!actif) return;

        setUtilisateur(resultat.user);

        if (page === "/" || page === "/connexion") {
          naviguer("/accueil");
        }
      } catch {
        if (!actif) return;

        setUtilisateur(null);

        if (page === "/accueil" || page === "/import-adherents") {
          naviguer("/connexion");
        }
      } finally {
        if (actif) setVerification(false);
      }
    };

    verifierConnexion();

    return () => {
      actif = false;
    };
  }, [page]);

  const deconnecter = async () => {
    try {
      await apiPost("/api/deconnexion", {});
    } finally {
      setUtilisateur(null);
      naviguer("/connexion");
    }
  };

  if (page === "/invitation/accept") {
    return (
      <AccepterInvitation
        onTerminer={() => naviguer("/connexion")}
      />
    );
  }

  if (verification) {
    return <p>Chargement...</p>;
  }

  if (page === "/accueil") {
    return (
      <Accueil
        utilisateur={utilisateur}
        onImporter={() => naviguer("/import-adherents")}
        onDeconnexion={deconnecter}
      />
    );
  }

  if (page === "/import-adherents") {
    return (
      <ImportAdherents
        onRetour={() => naviguer("/accueil")}
      />
    );
  }

  return (
    <Connexion
      onConnexion={(user) => {
        setUtilisateur(user);
        naviguer("/accueil");
      }}
    />
  );
}

export default App;