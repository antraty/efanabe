import re
import unicodedata
from sklearn.metrics.pairwise import cosine_similarity
from sentence_transformers import SentenceTransformer

FRENCH_HINTS = {
    "bonjour", "salut", "bonsoir", "coucou", "merci", "au revoir", "comment",
    "pourquoi", "quand", "quel", "quelle", "quels", "quelles", "quoi", "qui",
    "aide", "aider", "voir", "mes", "mon", "ma", "notes", "note", "moyenne",
    "devoir", "devoirs", "emploi", "temps", "agenda", "ecolage", "message",
    "messages", "profil", "mot", "passe", "langue", "francais", "classe",
    "professeur", "eleve", "bulletin", "absence", "absences", "retard", "retards",
    "historique", "historiques", "fonctionnalite", "fonctionnalites", "site",
    "plateforme", "matiere", "matieres", "lecon", "lecons", "actualite",
    "actualites", "rendu", "rendus", "corriger", "statistique", "statistiques",
    "ca va", "vas-tu", "suis-je", "installer", "pwa", "csv",
}

MALAGASY_HINTS = {
    "salama", "manao", "ahoana", "misaotra", "veloma", "taranja", "kilasy",
    "naoty", "salany", "mpianatra", "mpampianatra", "mpitantana", "fandaharam",
    "fandaharana", "rakitra", "hafatra", "fiteny", "fampiasana", "lesona",
    "fahatarana", "vaovao", "tantara", "tantarako", "mombamomba", "fiasa",
    "sehatra", "miandry", "voaloa", "tenimiafina", "taom-pianarana",
}


def normalize_text(text: str) -> str:
    text = (text or "").strip().lower()
    text = unicodedata.normalize("NFKD", text)
    text = "".join(ch for ch in text if not unicodedata.combining(ch))
    return re.sub(r"\s+", " ", text)


def detect_lang(text: str, preferred: str = "mg") -> str:
    norm = normalize_text(text)
    words = set(re.findall(r"[a-z0-9]+", norm))
    fr_score = len(words & FRENCH_HINTS)
    mg_score = len(words & MALAGASY_HINTS)
    if any(p in norm for p in ("ca va", "au revoir", "mot de passe", "emploi du temps", "qui suis-je", "qu'est-ce")):
        fr_score += 2
    if fr_score > mg_score:
        return "fr"
    if mg_score > fr_score:
        return "mg"
    return "fr" if preferred == "fr" else "mg"


def _has_any(norm: str, words: set[str], keywords: tuple[str, ...]) -> bool:
    for kw in keywords:
        k = normalize_text(kw)
        if " " in k:
            if k in norm:
                return True
        elif k in words:
            return True
    return False


# Base de connaissances interne dédiée exclusivement aux fonctionnalités d'E-Fanabe
FEATURE_DOCS = [
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "notes bulletin moyenne salany telovolana trimestre voir mes notes saisir notes appreciation",
        "mg": (
            "Fitantanana naoty sy Bulletin:\n"
            "• Mpianatra: ao amin'ny « Ireo naoty » no ahitana ny naoty rehetra, ary ao amin'ny « Ny Bulletiko » ny salany isaky ny telovolana, ny fanamarihana ary ny tsy fahatongavana.\n"
            "• Mpampianatra: ao amin'ny « Fitantanana naoty », misy tabilao (onglet) isaky ny taranja ahafahana manampy, manova na mamafa naoty araka ny kilasy sy telovolana.\n"
            "• Mpitantana: afaka mijery ny bulletin-n'ny mpianatra tsirairay ao amin'ny menu « Bulletin »."
        ),
        "fr": (
            "Notes et Bulletins :\n"
            "• Élève : consultez vos notes détaillées dans « Mes notes » et vos moyennes pondérées par trimestre dans « Mon Bulletin ».\n"
            "• Professeur : dans « Gestion des notes », sélectionnez votre matière par onglet, puis la classe, le trimestre et l'année scolaire pour saisir ou modifier les notes.\n"
            "• Administration : accès complet aux bulletins des élèves depuis le menu « Bulletin »."
        ),
    },
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "devoir devoirs fampiasana lesona lecon cours rakitra rendre devoir telecharger uploader corriger",
        "mg": (
            "Lesona (Rakitra) sy Devoir:\n"
            "• Mpianatra: ao amin'ny « Ireo fampiasana miandry » no hita ireo devoir mbola tsy nalefa sy lesona; ao amin'ny « Sokajy fianarana » -> taranja no hakana rakitra sy handefasana ny valin'ny devoir.\n"
            "• Mpampianatra: ao amin'ny « Rakitra & Cours » no andefasana lesona/devoir ho an'ny kilasy, ijerenao ny devoir nalefan'ny mpianatra sy hanomezana fanamarihana (appréciation)."
        ),
        "fr": (
            "Cours (Fichiers) et Devoirs :\n"
            "• Élève : retrouvez vos travaux à faire dans « Devoirs & Leçons » ou ouvrez une matière dans « Matières » pour télécharger les leçons et déposer votre devoir.\n"
            "• Professeur : la page « Fichiers & Cours » permet de publier des cours et devoirs par classe, suivre les rendus des élèves et saisir vos appréciations."
        ),
    },
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "emploi du temps agenda fandaharam-potoana fandaharana horaire cours examen reunion salle google agenda",
        "mg": (
            "Fandaharam-potoana (Agenda):\n"
            "• Ao amin'ny menu « Fandaharam-potoana » dia hita amin'ny endrika Google Agenda (isan-kerinandro, isan'andro na lisitra) ny fampianarana, fanadinana, fihaonana ary hetsika.\n"
            "• Ny mpitantana no manampy sy manova ny fandaharam-potoana ao amin'ny « Hanampy fandaharam-potoana » sy « Lisitry ny fandaharam-potoana »."
        ),
        "fr": (
            "Emploi du temps (Agenda) :\n"
            "• Le menu « Emploi du temps » affiche vos séances en vue semaine, jour ou liste (cours, examens, réunions, événements) avec salle et horaire.\n"
            "• L'administration planifie et modifie les créneaux depuis « Ajouter emploi du temps » et « Liste emploi du temps »."
        ),
    },
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "messagerie message messages hafatra email groupe boite reception repondre non lu",
        "mg": (
            "Hafatra sy Email iombonana:\n"
            "• Mpianatra / Mpampianatra / Mpitantana: ny menu « Hafatra » dia ahafahana mandefa sy mamaly hafatra anatiny (miaraka amin'ny isa mena raha misy hafatra tsy voavaky).\n"
            "• Ny mpitantana dia afaka mandefa « Email iombonana » miaraka amin'ny hafatra anatiny sy mailaka ivelany ho an'ny kilasy na ny sekoly manontolo."
        ),
        "fr": (
            "Messagerie et Emails groupés :\n"
            "• Tous les profils disposent du menu « Messages » pour envoyer, lire et répondre aux messages internes (avec badge de messages non lus).\n"
            "• L'administration peut aussi envoyer des annonces ciblées (messagerie interne + email externe + actualité) via « Email groupé »."
        ),
    },
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "ecolage saram-pianarana paiement payer frais scolarite facture mois impaye",
        "mg": (
            "Écolage (Saram-pianarana):\n"
            "• Ny mpianatra dia mahita ny satan'ny écolage-ny eo amin'ny Pejy Fandraisana ary afaka manontany an'i Boty.\n"
            "• Ny mpitantana no mirakitra sy manavao ny fandoavana isam-bolana avy ao amin'ny « Lisitry ny mpianatra »."
        ),
        "fr": (
            "Écolage (Frais de scolarité) :\n"
            "• L'élève voit son dernier statut d'écolage dès son tableau de bord et peut consulter son historique ici via Boty.\n"
            "• L'administration gère les paiements mensuels depuis la fiche écolage accessible dans « Liste des élèves »."
        ),
    },
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "absence absences retard retards fahatarana tsy fahatongavana assiduite presence",
        "mg": (
            "Fahatarana sy Tsy fahatongavana:\n"
            "• Hita ao amin'ny Bulletin-n'ny mpianatra ny fitambaran'ny tsy fahatongavana sy fahatarana.\n"
            "• Ny mpitantana no mirakitra izany ho an'ny mpianatra sy mpampianatra ao amin'ny « Fahatarana sy tsy fahatongavana »."
        ),
        "fr": (
            "Retards et Absences :\n"
            "• Le total des absences et retards de l'élève est intégré directement dans son bulletin.\n"
            "• L'administration enregistre et suit les retards/absences des élèves et professeurs via « Retards et absences »."
        ),
    },
    {
        "roles": {"mpianatra", "mpampianatra", "admin"},
        "search": "profil mot de passe tenimiafina photo sary compte langue francais malagasy drapeau pwa installer application",
        "mg": (
            "Profil, Fiteny ary Fampiharana (PWA):\n"
            "• Ao amin'ny « Profil ahy » no ahitana ny mombamomba anao sy ny fanovana tenimiafina (ary sary ho an'ny mpampianatra).\n"
            "• Eny amin'ny lohany ambony havanana misy bokotra MG / FR hanovana fiteny, bokotra « App » hametrahana ny PWA, ary bokotra « Hivoaka »."
        ),
        "fr": (
            "Profil, Langue et Application (PWA) :\n"
            "• Rendez-vous dans « Mon profil » pour consulter vos informations et modifier votre mot de passe (et photo/coordonnées pour les professeurs).\n"
            "• Dans la barre supérieure à droite : sélecteur de langue MG / FR, bouton « App » pour installer l'application PWA, et bouton « Déconnexion »."
        ),
    },
    {
        "roles": {"admin"},
        "search": "import export csv audit log historique activite configuration annee scolaire taom-pianarana gestion eleves professeurs",
        "mg": (
            "Fitaovan'ny Mpitantana (Admin):\n"
            "• Fitantanana mpianatra sy mpampianatra (fanoratana, fanovana, fanafarana CSV, fanondranana CSV).\n"
            "• « Tantaran'ny hetsika » (Audit Log & Email Logs) sy « Fitanterana sekoly » hanovana ny taom-pianarana ankapobeny."
        ),
        "fr": (
            "Outils d'administration :\n"
            "• Gestion complète des élèves et professeurs (ajout, modification, import CSV, export CSV).\n"
            "• « Historique d'activité » (journal d'audit et logs d'emails) et « Configuration école » pour définir l'année scolaire active."
        ),
    },
]


class Mpamantatra:
    def __init__(self):
        self.modely = SentenceTransformer("all-MiniLM-L6-v2")
        self.feature_texts = [f["search"] for f in FEATURE_DOCS]
        self.feature_emb = self.modely.encode(self.feature_texts) if self.feature_texts else None

    def _role_label(self, role: str, lang: str) -> str:
        labels = {
            "mpianatra": ("Mpianatra", "Élève"),
            "mpampianatra": ("Mpampianatra", "Professeur"),
            "admin": ("Mpitantana (Admin)", "Administrateur"),
        }
        mg, fr = labels.get(role, ("Mpampiasa", "Utilisateur"))
        return fr if lang == "fr" else mg

    def _user_full_name(self, ctx: dict) -> str:
        prof = ctx.get("profile") or {}
        name = f"{prof.get('anarana', '')} {prof.get('fanampiny', '')}".strip()
        return name or prof.get("solonanarana") or ("Mpampiasa" if ctx.get("role") else "E-Fanabe")

    def _reply_identity(self, ctx: dict, lang: str) -> str:
        role = ctx.get("role", "")
        if not role:
            return (
                "Tsy mbola voafaritra ny kaontinao ato amin'ny session."
                if lang == "mg"
                else "Votre profil de session n'est pas encore identifié."
            )
        prof = ctx.get("profile") or {}
        full_name = self._user_full_name(ctx)
        role_lbl = self._role_label(role, lang)
        taom = ctx.get("taom_pianarana", "")
        unread = ctx.get("unread_messages", 0)

        if role == "mpianatra":
            kilasy = prof.get("kilasy") or "-"
            username = prof.get("solonanarana") or "-"
            dob = prof.get("daty_nahaterahana") or "-"
            if lang == "fr":
                return (
                    f"Vous êtes connecté(e) en tant que **{role_lbl}** : {full_name}\n"
                    f"• Identifiant : {username}\n"
                    f"• Classe : {kilasy} | Année scolaire : {taom}\n"
                    f"• Date de naissance : {dob}\n"
                    f"• Messages non lus : {unread}"
                )
            return (
                f"Miditra amin'ny kaonty **{role_lbl}** ianao : {full_name}\n"
                f"• Solon'anarana : {username}\n"
                f"• Kilasy : {kilasy} | Taom-pianarana : {taom}\n"
                f"• Daty nahaterahana : {dob}\n"
                f"• Hafatra tsy voavaky : {unread}"
            )

        if role == "mpampianatra":
            subjects = ctx.get("subjects") or []
            classes = ctx.get("classes") or []
            subj_str = ", ".join(subjects) if subjects else (prof.get("taranja") or "-")
            cls_str = ", ".join(classes) if classes else "-"
            email = prof.get("mailaka") or "-"
            if lang == "fr":
                return (
                    f"Vous êtes connecté(e) en tant que **{role_lbl}** : {full_name}\n"
                    f"• Matière(s) enseignée(s) : {subj_str}\n"
                    f"• Classe(s) associée(s) : {cls_str}\n"
                    f"• Email : {email} | Année scolaire : {taom}\n"
                    f"• Messages non lus : {unread}"
                )
            return (
                f"Miditra amin'ny kaonty **{role_lbl}** ianao : {full_name}\n"
                f"• Taranja ampianarina : {subj_str}\n"
                f"• Kilasy : {cls_str}\n"
                f"• Mailaka : {email} | Taom-pianarana : {taom}\n"
                f"• Hafatra tsy voavaky : {unread}"
            )

        # admin
        stats = ctx.get("stats") or {}
        if lang == "fr":
            return (
                f"Vous êtes connecté(e) en tant que **{role_lbl}** : {full_name}\n"
                f"• Année scolaire active : {taom}\n"
                f"• Établissement : {stats.get('students', 0)} élève(s), {stats.get('teachers', 0)} professeur(s)\n"
                f"• Messages non lus : {unread}"
            )
        return (
            f"Miditra amin'ny kaonty **{role_lbl}** ianao : {full_name}\n"
            f"• Taom-pianarana ankehitriny : {taom}\n"
            f"• Sekoly : mpianatra {stats.get('students', 0)}, mpampianatra {stats.get('teachers', 0)}\n"
            f"• Hafatra tsy voavaky : {unread}"
        )

    def _reply_notes(self, ctx: dict, norm_q: str, lang: str) -> str:
        role = ctx.get("role", "")
        if role == "mpianatra":
            notes = ctx.get("notes") or []
            bulletins = ctx.get("bulletins") or []
            if not notes and not bulletins:
                return (
                    "Tsy mbola misy naoty voarakitra ho anao amin'izao fotoana izao. Jereo ao amin'ny menu « Ireo naoty » na « Ny Bulletiko »."
                    if lang == "mg"
                    else "Aucune note n'est encore enregistrée pour votre compte. Vous pourrez les consulter dans « Mes notes » ou « Mon Bulletin »."
                )

            # Filtrer si l'utilisateur cite une matière précise
            matched_notes = [n for n in notes if normalize_text(n.get("matiere", "")) in norm_q]
            display_notes = matched_notes if matched_notes else notes[:6]

            lines = []
            if lang == "fr":
                lines.append("📊 Vos notes récentes :" if not matched_notes else "📊 Vos notes pour la matière demandée :")
                for n in display_notes:
                    t_info = f" | T{n.get('telovolana', 1)}" if n.get("telovolana") else ""
                    d_info = f" ({n.get('date_note')})" if n.get("date_note") else ""
                    lines.append(f"• {n.get('matiere', '-')} : {n.get('note', '-')}/20 (coef {n.get('coefficient', 1)}{t_info}){d_info}")
                if bulletins:
                    lines.append("\n🎓 Vos moyennes par trimestre :")
                    for b in bulletins:
                        avg = b.get("general_avg")
                        avg_str = f"{avg}/20 ({b.get('general_appreciation', '')})" if avg is not None else "-"
                        lines.append(f"• Trimestre {b.get('trimester')} : {avg_str} | Absences: {b.get('absences', 0)}, Retards: {b.get('retards', 0)}")
                lines.append("\n👉 Détails complets dans « Mes notes » et « Mon Bulletin ».")
            else:
                lines.append("📊 Ireo naotinao farany :" if not matched_notes else "📊 Ireo naotinao amin'ilay taranja :")
                for n in display_notes:
                    t_info = f" | Telovolana {n.get('telovolana', 1)}" if n.get("telovolana") else ""
                    d_info = f" ({n.get('date_note')})" if n.get("date_note") else ""
                    lines.append(f"• {n.get('matiere', '-')} : {n.get('note', '-')}/20 (coef {n.get('coefficient', 1)}{t_info}){d_info}")
                if bulletins:
                    lines.append("\n🎓 Salany isaky ny telovolana :")
                    for b in bulletins:
                        avg = b.get("general_avg")
                        avg_str = f"{avg}/20 ({b.get('general_appreciation', '')})" if avg is not None else "-"
                        lines.append(f"• Telovolana {b.get('trimester')} : {avg_str} | Tsy tonga: {b.get('absences', 0)}, Tara: {b.get('retards', 0)}")
                lines.append("\n👉 Jereo amin'ny antsipiriany ao amin'ny « Ireo naoty » sy « Ny Bulletiko ».")
            return "\n".join(lines)

        if role == "mpampianatra":
            notes = ctx.get("recent_notes") or []
            total = ctx.get("notes_count", 0)
            if not notes:
                return (
                    "Tsy mbola nisy naoty nampidirinao. Mandehana ao amin'ny « Fitantanana naoty » hanombohana."
                    if lang == "mg"
                    else "Vous n'avez pas encore saisi de notes. Rendez-vous dans « Gestion des notes » pour commencer."
                )
            lines = []
            if lang == "fr":
                lines.append(f"📝 Vous avez saisi {total} note(s) au total. Dernières notes saisies :")
                for n in notes[:6]:
                    lines.append(f"• {n.get('anarana', '')} {n.get('fanampiny', '')} ({n.get('classe', '-')}) — {n.get('matiere', '-')} : {n.get('note', '-')}/20 (T{n.get('telovolana', 1)})")
                lines.append("\n👉 Pour ajouter ou modifier des notes, ouvrez « Gestion des notes » (un onglet par matière).")
            else:
                lines.append(f"📝 Naoty {total} no efa nampidirinao. Ireo naoty farany nomena :")
                for n in notes[:6]:
                    lines.append(f"• {n.get('anarana', '')} {n.get('fanampiny', '')} ({n.get('classe', '-')}) — {n.get('matiere', '-')} : {n.get('note', '-')}/20 (Telovolana {n.get('telovolana', 1)})")
                lines.append("\n👉 Ao amin'ny « Fitantanana naoty » (onglet isaky ny taranja) no anampiana na anovana naoty.")
            return "\n".join(lines)

        stats = ctx.get("stats") or {}
        if lang == "fr":
            return f"📊 La base compte actuellement {stats.get('notes', 0)} note(s) enregistrée(s). Vous pouvez consulter et imprimer le bulletin de chaque élève dans le menu « Bulletin »."
        return f"📊 Misy naoty {stats.get('notes', 0)} voarakitra ao amin'ny rafitra ankehitriny. Ao amin'ny menu « Bulletin » no ahitana ny bulletin-n'ny mpianatra tsirairay."

    def _reply_devoirs_rakitra(self, ctx: dict, norm_q: str, lang: str) -> str:
        role = ctx.get("role", "")
        if role == "mpianatra":
            pending = ctx.get("pending_devoirs") or []
            submitted = ctx.get("submitted_devoirs") or []
            rakitra = ctx.get("rakitra") or []
            lines = []
            if lang == "fr":
                if pending:
                    lines.append(f"📌 Devoirs en attente ({len(pending)}) :")
                    for d in pending[:6]:
                        dl = d.get("date_limite") or "Sans date limite"
                        lines.append(f"• [{d.get('matiere', '-')}] {d.get('titre', '-')} — limite : {dl}")
                else:
                    lines.append("✅ Vous n'avez aucun devoir en attente pour le moment.")

                if submitted:
                    lines.append(f"\n📤 Vos derniers devoirs rendus ({len(submitted)}) :")
                    for s in submitted[:4]:
                        appr = s.get("appreciation") or "En attente de correction"
                        lines.append(f"• [{s.get('matiere', '-')}] {s.get('titre', '-')} ({s.get('date_envoi', '')}) — {appr}")

                if rakitra:
                    lines.append(f"\n📚 Dernières leçons de votre classe ({len(rakitra)}) :")
                    for r in rakitra[:4]:
                        lines.append(f"• [{r.get('matiere', '-')}] {r.get('titre', '-')} ({r.get('date_pub', '')})")
                lines.append("\n👉 Accédez à « Devoirs & Leçons » ou « Matières » pour télécharger ou envoyer un devoir.")
            else:
                if pending:
                    lines.append(f"📌 Devoirs miandry anao ({len(pending)}) :")
                    for d in pending[:6]:
                        dl = d.get("date_limite") or "Tsy misy daty farany"
                        lines.append(f"• [{d.get('matiere', '-')}] {d.get('titre', '-')} — daty farany : {dl}")
                else:
                    lines.append("✅ Tsy misy devoir miandry anao amin'izao fotoana izao.")

                if submitted:
                    lines.append(f"\n📤 Ireo devoir efa nalefanao farany ({len(submitted)}) :")
                    for s in submitted[:4]:
                        appr = s.get("appreciation") or "Mbola tsy voahitsy"
                        lines.append(f"• [{s.get('matiere', '-')}] {s.get('titre', '-')} ({s.get('date_envoi', '')}) — {appr}")

                if rakitra:
                    lines.append(f"\n📚 Lesona farany ho an'ny kilasinao ({len(rakitra)}) :")
                    for r in rakitra[:4]:
                        lines.append(f"• [{r.get('matiere', '-')}] {r.get('titre', '-')} ({r.get('date_pub', '')})")
                lines.append("\n👉 Jereo ao amin'ny « Ireo fampiasana miandry » na « Sokajy fianarana ».")
            return "\n".join(lines)

        if role == "mpampianatra":
            devoirs = ctx.get("devoirs") or []
            rendus = ctx.get("devoirs_rendus_recent") or []
            ungraded = ctx.get("devoirs_rendus_ungraded_count", 0)
            rakitra = ctx.get("rakitra") or []
            lines = []
            if lang == "fr":
                lines.append(f"📂 Devoirs publiés : {len(devoirs)} | Devoirs rendus à corriger : {ungraded}")
                if rendus:
                    lines.append("\n📥 Derniers devoirs rendus par vos élèves :")
                    for r in rendus[:6]:
                        status = r.get("appreciation") or "À corriger"
                        lines.append(f"• {r.get('anarana', '')} {r.get('fanampiny', '')} ({r.get('kilasy', '-')}) — {r.get('titre', '-')} [{r.get('matiere', '-')}] : {status}")
                elif devoirs:
                    lines.append("\nVos derniers devoirs publiés :")
                    for d in devoirs[:5]:
                        lines.append(f"• [{d.get('matiere', '-')} / {d.get('classe', '-')}] {d.get('titre', '-')} — {d.get('nb_rendus', 0)} rendu(s)")
                if rakitra:
                    lines.append(f"\n📚 Leçons publiées récemment : {len(rakitra)}")
                lines.append("\n👉 Gérez vos cours, devoirs et corrections dans « Fichiers & Cours ».")
            else:
                lines.append(f"📂 Devoirs navoakanao : {len(devoirs)} | Devoirs rendus mbola tsy voahitsy : {ungraded}")
                if rendus:
                    lines.append("\n📥 Ireo devoir nalefan'ny mpianatra farany :")
                    for r in rendus[:6]:
                        status = r.get("appreciation") or "Mbola tsy voahitsy"
                        lines.append(f"• {r.get('anarana', '')} {r.get('fanampiny', '')} ({r.get('kilasy', '-')}) — {r.get('titre', '-')} [{r.get('matiere', '-')}] : {status}")
                elif devoirs:
                    lines.append("\nIreo devoir navoakanao farany :")
                    for d in devoirs[:5]:
                        lines.append(f"• [{d.get('matiere', '-')} / {d.get('classe', '-')}] {d.get('titre', '-')} — {d.get('nb_rendus', 0)} nalefa")
                if rakitra:
                    lines.append(f"\n📚 Lesona navoaka farany : {len(rakitra)}")
                lines.append("\n👉 Ao amin'ny « Rakitra & Cours » no itantanana ny lesona, devoir ary fanitsiana.")
            return "\n".join(lines)

        stats = ctx.get("stats") or {}
        if lang == "fr":
            return f"📂 Il y a actuellement {stats.get('devoirs', 0)} devoir(s) enregistré(s) sur la plateforme. Les professeurs les gèrent depuis « Fichiers & Cours »."
        return f"📂 Misy devoir {stats.get('devoirs', 0)} voarakitra ato amin'ny sehatra. Ny mpampianatra no mitantana izany ao amin'ny « Rakitra & Cours »."

    def _reply_schedule(self, ctx: dict, lang: str) -> str:
        upcoming = ctx.get("schedule_upcoming") or []
        past = ctx.get("schedule_past") or []
        lines = []
        if lang == "fr":
            if upcoming:
                lines.append("📅 Votre emploi du temps à venir :")
                for ev in upcoming[:8]:
                    room = f" | Salle {ev['efitrano']}" if ev.get("efitrano") else ""
                    cls = f" | {ev['kilasy']}" if ev.get("kilasy") else ""
                    lines.append(f"• {ev.get('daty', '')} ({str(ev.get('ora_manomboka', ''))[:5]} - {str(ev.get('ora_mifarana', ''))[:5]}) : {ev.get('lohateny', '')} [{ev.get('karazana', '')}]{cls}{room}")
            else:
                lines.append("📅 Aucun cours ou événement à venir n'est planifié pour le moment.")
            if past:
                lines.append("\n🕒 Dernières séances passées :")
                for ev in past[:3]:
                    lines.append(f"• {ev.get('daty', '')} : {ev.get('lohateny', '')}")
            lines.append("\n👉 Vue complète (semaine / jour / liste) dans le menu « Emploi du temps ».")
        else:
            if upcoming:
                lines.append("📅 Ny fandaharam-potoananao ho avy :")
                for ev in upcoming[:8]:
                    room = f" | Efitrano {ev['efitrano']}" if ev.get("efitrano") else ""
                    cls = f" | {ev['kilasy']}" if ev.get("kilasy") else ""
                    lines.append(f"• {ev.get('daty', '')} ({str(ev.get('ora_manomboka', ''))[:5]} - {str(ev.get('ora_mifarana', ''))[:5]}) : {ev.get('lohateny', '')} [{ev.get('karazana', '')}]{cls}{room}")
            else:
                lines.append("📅 Tsy mbola misy fandaharam-potoana ho avy voasoratra amin'izao fotoana izao.")
            if past:
                lines.append("\n🕒 Fandaharana lasa farany :")
                for ev in past[:3]:
                    lines.append(f"• {ev.get('daty', '')} : {ev.get('lohateny', '')}")
            lines.append("\n👉 Jereo ny endrika feno (isan-kerinandro / isan'andro) ao amin'ny « Fandaharam-potoana ».")
        return "\n".join(lines)

    def _reply_ecolage(self, ctx: dict, lang: str) -> str:
        role = ctx.get("role", "")
        if role == "mpianatra":
            rows = ctx.get("ecolage") or []
            if not rows:
                return (
                    "Tsy mbola misy tantaran'ny écolage voasoratra ho anao."
                    if lang == "mg"
                    else "Aucun historique d'écolage n'est encore enregistré pour votre compte."
                )
            lines = ["💳 " + ("Votre historique d'écolage :" if lang == "fr" else "Tantaran'ny écolage-nao :")]
            for r in rows[:10]:
                paid = int(r.get("efa_voaloa") or 0) == 1
                if lang == "fr":
                    st = f"Payé le {r['daty_voaloa']}" if paid and r.get("daty_voaloa") else ("Payé" if paid else "Impayé")
                else:
                    st = f"Efa voaloa tamin'ny {r['daty_voaloa']}" if paid and r.get("daty_voaloa") else ("Efa voaloa" if paid else "Tsy mbola voaloa")
                lines.append(f"• {r.get('volana', '-')} {r.get('taona', '')} : {r.get('vola', 0)} Ar — {st}")
            return "\n".join(lines)
        if role == "admin":
            unpaid = (ctx.get("stats") or {}).get("unpaid_ecolage", 0)
            if lang == "fr":
                return f"💳 Il y a actuellement {unpaid} ligne(s) d'écolage impayée(s). Gérez les paiements depuis « Liste des élèves » (icône écolage)."
            return f"💳 Misy écolage {unpaid} mbola tsy voaloa ao amin'ny rafitra. Ao amin'ny « Lisitry ny mpianatra » no itantanana izany."
        return (
            "Ny saram-pianarana (écolage) dia tantanin'ny mpitantana ho an'ny mpianatra."
            if lang == "mg"
            else "L'écolage concerne les élèves et est géré par l'administration."
        )

    def _reply_attendance(self, ctx: dict, lang: str) -> str:
        role = ctx.get("role", "")
        if role in ("mpianatra", "mpampianatra"):
            rows = ctx.get("attendance") or []
            abs_cnt = sum(1 for r in rows if r.get("karazana") == "Absence")
            ret_cnt = sum(1 for r in rows if r.get("karazana") == "Retard")
            if not rows:
                return (
                    "✅ Tsy manana fahatarana na tsy fahatongavana voarakitra ianao."
                    if lang == "mg"
                    else "✅ Aucun retard ni absence n'est enregistré à votre dossier."
                )
            lines = []
            if lang == "fr":
                lines.append(f"🕒 Bilan assiduité : {abs_cnt} absence(s), {ret_cnt} retard(s) enregistré(s) :")
                for r in rows[:8]:
                    note = f" ({r['fanamarihana']})" if r.get("fanamarihana") else ""
                    lines.append(f"• {r.get('daty', '')} — {r.get('karazana', '')}{note}")
            else:
                lines.append(f"🕒 Tsy fahatongavana ({abs_cnt}) sy fahatarana ({ret_cnt}) voarakitra :")
                for r in rows[:8]:
                    note = f" ({r['fanamarihana']})" if r.get("fanamarihana") else ""
                    lines.append(f"• {r.get('daty', '')} — {r.get('karazana', '')}{note}")
            return "\n".join(lines)

        cnt = (ctx.get("stats") or {}).get("attendance_count", 0)
        if lang == "fr":
            return f"🕒 {cnt} enregistrement(s) d'absences/retards au total. Consultez le détail dans « Retards et absences »."
        return f"🕒 Misy firaketana fahatarana/tsy fahatongavana miisa {cnt}. Jereo ao amin'ny « Fahatarana sy tsy fahatongavana »."

    def _reply_messages(self, ctx: dict, lang: str) -> str:
        unread = ctx.get("unread_messages", 0)
        sent = ctx.get("sent_messages_count", 0)
        recent = ctx.get("recent_messages") or []
        lines = []
        if lang == "fr":
            lines.append(f"✉️ Messagerie : {unread} message(s) non lu(s) | {sent} message(s) envoyé(s).")
            if recent:
                lines.append("\nDerniers messages reçus :")
                for m in recent:
                    etat = "Lu" if int(m.get("voavaky") or 0) == 1 else "Non lu"
                    lines.append(f"• De {m.get('sender_name', '-')} : « {m.get('sujet', '-')} » [{etat}] ({str(m.get('created_at', ''))[:16]})")
            else:
                lines.append("Votre boîte de réception est vide pour le moment.")
            lines.append("\n👉 Ouvrez le menu « Messages » pour lire ou répondre.")
        else:
            lines.append(f"✉️ Hafatra : {unread} tsy voavaky | {sent} efa nalefa.")
            if recent:
                lines.append("\nHafatra voaray farany :")
                for m in recent:
                    etat = "Voavaky" if int(m.get("voavaky") or 0) == 1 else "Vaovao"
                    lines.append(f"• Avy amin'i {m.get('sender_name', '-')} : « {m.get('sujet', '-')} » [{etat}] ({str(m.get('created_at', ''))[:16]})")
            else:
                lines.append("Mbola tsy misy hafatra ao amin'ny boatinao.")
            lines.append("\n👉 Jereo ao amin'ny menu « Hafatra » raha hamaky na hamaly.")
        return "\n".join(lines)

    def _reply_vaovao(self, ctx: dict, lang: str) -> str:
        news = ctx.get("vaovao") or []
        if not news:
            return (
                "📰 Tsy mbola misy vaovao navoaka ho anao amin'izao fotoana izao."
                if lang == "mg"
                else "📰 Aucune actualité récente pour votre profil pour le moment."
            )
        lines = ["📰 " + ("Dernières actualités :" if lang == "fr" else "Vaovao farany :")]
        for v in news:
            lines.append(f"• {v.get('daty', '')} — {v.get('lohateny', '-')} ({v.get('mpandefa', 'Admin')})")
        return "\n".join(lines)

    def _reply_history(self, ctx: dict, lang: str) -> str:
        role = ctx.get("role", "")
        full_name = self._user_full_name(ctx)
        lines = []

        if role == "mpianatra":
            notes = ctx.get("notes") or []
            submitted = ctx.get("submitted_devoirs") or []
            pending = ctx.get("pending_devoirs") or []
            ecolage = ctx.get("ecolage") or []
            att = ctx.get("attendance") or []
            msgs = ctx.get("recent_messages") or []
            if lang == "fr":
                lines.append(f"🕘 Historique récent de votre compte ({full_name}) :")
                lines.append(f"• Notes enregistrées : {len(notes)} (dernière : {notes[0]['matiere']} {notes[0]['note']}/20)" if notes else "• Notes : aucune pour le moment")
                lines.append(f"• Devoirs : {len(submitted)} rendu(s), {len(pending)} en attente")
                if submitted:
                    lines.append(f"  ↳ Dernier rendu : « {submitted[0]['titre']} » le {submitted[0]['date_envoi']}")
                if ecolage:
                    paid = int(ecolage[0].get("efa_voaloa") or 0) == 1
                    lines.append(f"• Dernier écolage : {ecolage[0]['volana']} {ecolage[0]['taona']} — {'Payé' if paid else 'Impayé'}")
                lines.append(f"• Assiduité : {len(att)} événement(s) enregistré(s)")
                lines.append(f"• Messagerie : {ctx.get('unread_messages', 0)} non lu(s), {ctx.get('sent_messages_count', 0)} envoyé(s)")
                if msgs:
                    lines.append(f"  ↳ Dernier message reçu : « {msgs[0]['sujet']} » de {msgs[0]['sender_name']}")
            else:
                lines.append(f"🕘 Tantaran'ny kaontinao farany ({full_name}) :")
                lines.append(f"• Naoty voarakitra : {len(notes)} (farany : {notes[0]['matiere']} {notes[0]['note']}/20)" if notes else "• Naoty : tsy mbola misy")
                lines.append(f"• Devoir : {len(submitted)} efa nalefa, {len(pending)} miandry")
                if submitted:
                    lines.append(f"  ↳ Nalefa farany : « {submitted[0]['titre']} » tamin'ny {submitted[0]['date_envoi']}")
                if ecolage:
                    paid = int(ecolage[0].get("efa_voaloa") or 0) == 1
                    lines.append(f"• Écolage farany : {ecolage[0]['volana']} {ecolage[0]['taona']} — {'Efa voaloa' if paid else 'Tsy mbola voaloa'}")
                lines.append(f"• Fahatarana / Tsy fahatongavana : {len(att)} voarakitra")
                lines.append(f"• Hafatra : {ctx.get('unread_messages', 0)} tsy voavaky, {ctx.get('sent_messages_count', 0)} nalefa")
                if msgs:
                    lines.append(f"  ↳ Hafatra farany : « {msgs[0]['sujet']} » avy amin'i {msgs[0]['sender_name']}")
            return "\n".join(lines)

        if role == "mpampianatra":
            notes = ctx.get("recent_notes") or []
            devoirs = ctx.get("devoirs") or []
            rendus = ctx.get("devoirs_rendus_recent") or []
            rakitra = ctx.get("rakitra") or []
            if lang == "fr":
                lines.append(f"🕘 Historique récent de votre compte ({full_name}) :")
                lines.append(f"• Matières : {', '.join(ctx.get('subjects') or []) or '-'}")
                lines.append(f"• Notes saisies : {ctx.get('notes_count', 0)} au total")
                if notes:
                    lines.append(f"  ↳ Dernière note : {notes[0]['anarana']} {notes[0]['fanampiny']} ({notes[0]['matiere']} : {notes[0]['note']}/20)")
                lines.append(f"• Cours publiés : {len(rakitra)} | Devoirs publiés : {len(devoirs)}")
                lines.append(f"• Devoirs rendus à corriger : {ctx.get('devoirs_rendus_ungraded_count', 0)}")
                if rendus:
                    lines.append(f"  ↳ Dernier rendu reçu : {rendus[0]['anarana']} {rendus[0]['fanampiny']} — « {rendus[0]['titre']} »")
                lines.append(f"• Messagerie : {ctx.get('unread_messages', 0)} non lu(s), {ctx.get('sent_messages_count', 0)} envoyé(s)")
            else:
                lines.append(f"🕘 Tantaran'ny kaontinao farany ({full_name}) :")
                lines.append(f"• Taranja : {', '.join(ctx.get('subjects') or []) or '-'}")
                lines.append(f"• Naoty nampidirina : {ctx.get('notes_count', 0)}")
                if notes:
                    lines.append(f"  ↳ Naoty farany : {notes[0]['anarana']} {notes[0]['fanampiny']} ({notes[0]['matiere']} : {notes[0]['note']}/20)")
                lines.append(f"• Lesona navoaka : {len(rakitra)} | Devoir navoaka : {len(devoirs)}")
                lines.append(f"• Devoir miandry fanitsiana : {ctx.get('devoirs_rendus_ungraded_count', 0)}")
                if rendus:
                    lines.append(f"  ↳ Devoir voaray farany : {rendus[0]['anarana']} {rendus[0]['fanampiny']} — « {rendus[0]['titre']} »")
                lines.append(f"• Hafatra : {ctx.get('unread_messages', 0)} tsy voavaky, {ctx.get('sent_messages_count', 0)} nalefa")
            return "\n".join(lines)

        # admin
        audits = ctx.get("audit_log") or []
        emails = ctx.get("email_logs") or []
        if lang == "fr":
            lines.append("🕘 Historique récent d'activité (Audit Log) :")
            for a in audits[:6]:
                lines.append(f"• [{str(a.get('created_at', ''))[:16]}] {a.get('user_name', '')} — {a.get('action', '')} : {a.get('details', '')}")
            if not audits:
                lines.append("• Aucune action enregistrée dans le journal.")
            if emails:
                lines.append(f"\n📧 Derniers emails groupés ({len(emails)}) : « {emails[0].get('sujet', '')} » ({emails[0].get('statut', '')})")
        else:
            lines.append("🕘 Tantaran'ny hetsika farany (Audit Log) :")
            for a in audits[:6]:
                lines.append(f"• [{str(a.get('created_at', ''))[:16]}] {a.get('user_name', '')} — {a.get('action', '')} : {a.get('details', '')}")
            if not audits:
                lines.append("• Tsy mbola misy hetsika voarakitra.")
            if emails:
                lines.append(f"\n📧 Email nalefa farany ({len(emails)}) : « {emails[0].get('sujet', '')} » ({emails[0].get('statut', '')})")
        return "\n".join(lines)

    def _reply_features_overview(self, ctx: dict, lang: str) -> str:
        role = ctx.get("role", "mpianatra")
        if role == "mpianatra":
            if lang == "fr":
                return (
                    "✨ Fonctionnalités disponibles pour votre compte Élève sur E-Fanabe :\n"
                    "• **Accueil** : résumé de votre écolage, dernières notes, emploi du temps et actualités.\n"
                    "• **Mes notes & Mon Bulletin** : notes détaillées et moyennes pondérées par trimestre + absences/retards.\n"
                    "• **Emploi du temps** : planning style Google Agenda (semaine, jour, liste).\n"
                    "• **Devoirs & Leçons / Matières** : télécharger les cours et rendre vos devoirs en ligne.\n"
                    "• **Messages** : communiquer avec vos professeurs et l'administration.\n"
                    "• **Mon profil** : consulter vos infos et changer votre mot de passe.\n"
                    "• **Barre supérieure** : langue MG/FR, installation PWA (« App ») et déconnexion."
                )
            return (
                "✨ Ireo fiasa azonao ampiasaina amin'ny kaonty Mpianatra ao amin'ny E-Fanabe :\n"
                "• **Pejy fandraisana** : fijerena ny écolage, naoty farany, fandaharam-potoana ary vaovao.\n"
                "• **Ireo naoty & Ny Bulletiko** : naoty sy salany isaky ny telovolana + tsy fahatongavana.\n"
                "• **Fandaharam-potoana** : endrika Google Agenda (isan-kerinandro, isan'andro, lisitra).\n"
                "• **Ireo fampiasana miandry / Sokajy fianarana** : maka lesona sy mandefa devoir.\n"
                "• **Hafatra** : mifandray amin'ny mpampianatra sy mpitantana.\n"
                "• **Profil ahy** : mijery mombamomba sy manova tenimiafina.\n"
                "• **Lohany** : manova fiteny MG/FR, mametraka ny PWA (« App ») ary mivoaka."
            )

        if role == "mpampianatra":
            if lang == "fr":
                return (
                    "✨ Fonctionnalités disponibles pour votre compte Professeur sur E-Fanabe :\n"
                    "• **Accueil** : vos matières, devoirs à corriger, emploi du temps et dernières notes saisies.\n"
                    "• **Gestion des notes** : saisie/modification des notes avec un onglet dédié par matière.\n"
                    "• **Emploi du temps** : planning Google Agenda filtré sur vos cours.\n"
                    "• **Fichiers & Cours** : publier des leçons/devoirs et corriger les rendus des élèves.\n"
                    "• **Actualités & Messages** : suivre les annonces et échanger avec élèves/administration.\n"
                    "• **Mon profil** : modifier vos coordonnées, photo et mot de passe.\n"
                    "• **Barre supérieure** : langue MG/FR, installation PWA (« App ») et déconnexion."
                )
            return (
                "✨ Ireo fiasa azonao ampiasaina amin'ny kaonty Mpampianatra ao amin'ny E-Fanabe :\n"
                "• **Pejy fandraisana** : taranja, devoir miandry fanitsiana, fandaharam-potoana ary naoty farany.\n"
                "• **Fitantanana naoty** : mampiditra sy manova naoty (onglet isaky ny taranja).\n"
                "• **Fandaharam-potoana** : agenda manokana ho an'ny fampianaranao.\n"
                "• **Rakitra & Cours** : mandefa lesona/devoir ary manamarina ireo nalefan'ny mpianatra.\n"
                "• **Vaovao & Hafatra** : mahita vaovao sy mifandray amin'ny mpianatra/mpitantana.\n"
                "• **Profil ahy** : manova mombamomba, sary ary tenimiafina."
            )

        if lang == "fr":
            return (
                "✨ Fonctionnalités disponibles pour l'Administrateur sur E-Fanabe :\n"
                "• **Élèves & Professeurs** : inscription, modification, suppression, import/export CSV, multi-matières.\n"
                "• **Écolage & Bulletins** : suivi des paiements mensuels et impression des bulletins.\n"
                "• **Emploi du temps** : ajout/édition des créneaux et vue Google Agenda.\n"
                "• **Actualités, Messagerie & Emails groupés** : communication interne + email externe.\n"
                "• **Retards/Absences, Historique d'activité (Audit) & Configuration école** (année scolaire)."
            )
        return (
            "✨ Ireo fiasa ho an'ny Mpitantana ao amin'ny E-Fanabe :\n"
            "• **Mpianatra & Mpampianatra** : fanoratana, fanovana, famafana, import/export CSV.\n"
            "• **Écolage & Bulletin** : fanaraha-maso ny fandoavana sy bulletin.\n"
            "• **Fandaharam-potoana** : fanampiana sy fanovana ny agenda.\n"
            "• **Vaovao, Hafatra & Email iombonana** : fifandraisana anatiny sy mailaka ivelany.\n"
            "• **Fahatarana, Tantaran'ny hetsika (Audit) & Fitanterana sekoly** (taom-pianarana)."
        )

    def _search_features(self, query: str, role: str, lang: str) -> str | None:
        if self.feature_emb is None:
            return None
        emb = self.modely.encode([query])
        scores = cosine_similarity(emb, self.feature_emb)[0]
        q_words = set(re.findall(r"[a-z0-9]{3,}", normalize_text(query)))

        best_doc = None
        best_score = 0.0
        best_cos = 0.0
        best_overlap = 0
        for idx, doc in enumerate(FEATURE_DOCS):
            cos = float(scores[idx])
            doc_words = set(doc["search"].split())
            overlap = len(q_words & doc_words)
            hybrid = cos + 0.18 * min(overlap, 3)
            if hybrid > best_score:
                best_score = hybrid
                best_doc = doc
                best_cos = cos
                best_overlap = overlap

        if best_doc is not None and ((best_overlap >= 1 and best_score >= 0.45) or best_cos >= 0.55):
            return best_doc[lang]
        return None

    def valio(self, fanontaniana: str, preferred_lang: str = "mg", context: dict | None = None) -> str:
        text = (fanontaniana or "").strip()
        ctx = context or {}
        lang = detect_lang(text, preferred_lang)
        role = ctx.get("role", "")

        if not text:
            return "Mampidira fanontaniana azafady." if lang == "mg" else "Veuillez poser une question."

        norm = normalize_text(text)
        words = set(re.findall(r"[a-z0-9]+", norm))

        # 1. Salutations personnalisées
        if _has_any(norm, words, ("bonjour", "salut", "bonsoir", "coucou", "hello", "hi", "salama", "manao ahoana", "akory", "miarahaba", "ca va", "comment vas")):
            if role:
                name = self._user_full_name(ctx)
                role_lbl = self._role_label(role, lang)
                if lang == "fr":
                    return (
                        f"Bonjour {name} ({role_lbl}) ! Je suis Boty, votre assistant E-Fanabe.\n"
                        "Je peux répondre sur votre profil, vos historiques (notes, devoirs, emploi du temps, écolage, absences, messages) "
                        "et vous expliquer toutes les fonctionnalités du site. Que souhaitez-vous consulter ?"
                    )
                return (
                    f"Salama {name} ({role_lbl}) ! Izaho no Boty, mpanampy manokana ao amin'ny E-Fanabe.\n"
                    "Afaka manome ny mombamomba anao, ny tantaranao (naoty, devoir, fandaharam-potoana, écolage, fahatarana, hafatra) "
                    "sy manazava ny fiasan'ny sehatra aho. Inona no tianao hojerena?"
                )
            return (
                "Salama! Izaho no Boty E-Fanabe. Afaka manampy anao momba ny kaontinao sy ny fiasan'ny sehatra aho."
                if lang == "mg"
                else "Bonjour ! Je suis Boty E-Fanabe. Je peux vous aider concernant votre compte et les fonctionnalités du site."
            )

        if _has_any(norm, words, ("misaotra", "merci", "thanks", "thank you", "mankasitraka")):
            return (
                "Tsy misy fisaorana! Raha mbola misy fanontaniana momba ny kaontinao na ny E-Fanabe dia manontania hatrany."
                if lang == "mg"
                else "Avec plaisir ! N'hésitez pas si vous avez d'autres questions sur votre compte ou sur E-Fanabe."
            )

        if _has_any(norm, words, ("veloma", "mandra-pihaona", "au revoir", "bye", "a bientot", "bonne journee")):
            return (
                "Veloma! Mirary fahombiazana amin'ny fianarana sy fampianarana ao amin'ny E-Fanabe."
                if lang == "mg"
                else "Au revoir ! Bonne continuation sur E-Fanabe."
            )

        # 2. Questions sur l'utilisateur / son profil / qui est-il
        if _has_any(norm, words, ("iza aho", "qui suis-je", "qui suis je", "mon profil", "mombamomba ahy", "mombamomba", "taranja", "matiere", "matieres", "kilasy", "classe", "mon compte", "kaontiko")):
            # Si "taranja/matiere" est combiné avec "note", laisser _reply_notes traiter
            if not _has_any(norm, words, ("naoty", "note", "notes", "moyenne", "salany", "bulletin")):
                return self._reply_identity(ctx, lang)

        # 3. Historique global / bilan / activité
        if _has_any(norm, words, ("historique", "historiques", "tantara", "tantarako", "audit", "bilan", "resume", "activite", "logs")):
            return self._reply_history(ctx, lang)

        # 4. Notes / Bulletin / Moyenne (ou citation d'une matière connue de l'utilisateur)
        user_subjects = [normalize_text(s) for s in (ctx.get("subjects") or []) if s]
        user_subjects += [normalize_text(n.get("matiere", "")) for n in (ctx.get("notes") or []) if n.get("matiere")]
        mentions_subject = any(s and len(s) >= 3 and s in norm for s in set(user_subjects))
        if _has_any(norm, words, ("naoty", "note", "notes", "moyenne", "salany", "bulletin", "telovolana", "trimestre")) or mentions_subject:
            return self._reply_notes(ctx, norm, lang)

        # 5. Devoirs / Leçons / Rakitra / Rendus
        if _has_any(norm, words, ("devoir", "devoirs", "fampiasana", "rendu", "rendus", "corriger", "miandry", "lesona", "lecon", "lecons", "rakitra")):
            return self._reply_devoirs_rakitra(ctx, norm, lang)

        # 6. Emploi du temps / Agenda
        if _has_any(norm, words, ("fandaharam-potoana", "fandaharam", "fandaharana", "agenda", "emploi du temps", "horaire", "horaires", "planning", "cours aujourd", "anio", "rahampitso")):
            return self._reply_schedule(ctx, lang)

        # 7. Écolage
        if _has_any(norm, words, ("ecolage", "saram-pianarana", "paiement", "payer", "voaloa", "scolarite")):
            return self._reply_ecolage(ctx, lang)

        # 8. Absences / Retards
        if _has_any(norm, words, ("fahatarana", "tsy fahatongavana", "absence", "absences", "retard", "retards", "assiduite")):
            return self._reply_attendance(ctx, lang)

        # 9. Messages
        if _has_any(norm, words, ("hafatra", "message", "messages", "messagerie", "boite", "non lu")):
            return self._reply_messages(ctx, lang)

        # 10. Actualités / Vaovao
        if _has_any(norm, words, ("vaovao", "actualite", "actualites", "annonce", "annonces")):
            return self._reply_vaovao(ctx, lang)

        # 11. Vue d'ensemble des fonctionnalités du site
        if _has_any(norm, words, ("fonctionnalite", "fonctionnalites", "fiasa", "aide", "fanampiana", "help", "que fais-tu", "inona no vitanao", "iza ianao", "qui es-tu", "qui es tu", "menu", "plateforme", "sehatra")):
            return self._reply_features_overview(ctx, lang)

        # 12. Recherche sémantique dans les fonctionnalités E-Fanabe (jamais fahalalana.txt)
        feat = self._search_features(text, role, lang)
        if feat:
            return feat

        # 13. Hors-sujet / réponse guidée
        if lang == "fr":
            return (
                "Je suis spécialisé uniquement sur votre compte E-Fanabe, vos historiques et les fonctionnalités du site.\n"
                "Vous pouvez par exemple me demander :\n"
                "• « Qui suis-je ? » ou « Quel est mon historique récent ? »\n"
                "• « Quelles sont mes notes / mon bulletin ? »\n"
                "• « Quels sont mes devoirs en attente / rendus ? »\n"
                "• « Quel est mon emploi du temps / mon écolage / mes messages ? »\n"
                "• « Quelles sont les fonctionnalités du site ? »"
            )
        return (
            "Momba ny kaontinao E-Fanabe, ny tantaranao ary ny fiasan'ny tranonkala ihany no valiako.\n"
            "Azonao anontaniana ohatra :\n"
            "• « Iza aho? » na « Inona ny tantarako tato? »\n"
            "• « Inona ny naotiko sy ny salany? »\n"
            "• « Misy devoir miandry na nalefa ve? »\n"
            "• « Inona ny fandaharam-potoanako / écolage-ko / hafatro? »\n"
            "• « Inona avy ny fiasa misy ato amin'ny E-Fanabe? »"
        )
