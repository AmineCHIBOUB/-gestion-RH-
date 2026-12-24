export interface Employe {
  id: number; nom: string; prenom: string; email: string; telephone: string | null; adresse: string | null;
  post_id: number | null; department_id: number | null; salaire: number | string; date_embauche: string; numero_securite_sociale: string; statut: string;
  department?: { id: number; name: string }; post?: { id: number; titre: string };
}
