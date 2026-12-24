<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateRedactionsTiersTable extends Migration
{
    protected string $table = "redactions_tiers";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `rubrique`  TEXT,
                `categorie` TEXT,
                `titre` TEXT,
                `contenu`   TEXT,
                `date_redaction`    TEXT,
                `validite`  TEXT,
                
                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`,`rubrique`,`categorie`,`titre`,`contenu`,`date_redaction`,`validite`) 
                VALUES (1,'Comptabilit&eacute;','Commandes et livraisons','Annonce d''un retard de livraison','Objet : Annonce d''un retard de livraison.

Apostrophe,

Un afflux de commandes tout &agrave; fait impr&eacute;vu a vid&eacute; notre stock et nous a oblig&eacute; &agrave; la mise en fabrication de nouveaux articles. 

De ce fait, &eacute;tant donn&eacute; que votre commande n&deg;... a &eacute;t&eacute; faite apr&egrave;s le ..., la livraison risque d''&ecirc;tre retard&eacute;e de ... jours.

Toutefois, si ce retard devait vous causer de graves d&eacute;sagr&eacute;ments, et &eacute;tant donn&eacute; que vous nous avez toujours t&eacute;moign&eacute; une grande confiance, il serait possible de trouver un arrangement.

Dans tous les cas, je vous prie d''accepter nos excuses pour ce l&eacute;ger incident, heureusement tout &agrave; fait exceptionnel. 

Formule de politesse.

                                                                                                                            Arnaud MABIKA','2017-07-31','Y'),
 (2,'Comptabilit&eacute;','Commandes et livraisons','Annulation de la commande','Objet : annulation de la commande.

    Apostrophe,

    Nous avons bien re&ccedil;u votre lettre nous exposant les raisons pour lesquelles il vous est impossible de respecter le d&eacute;lai de livraison convenu pour notre commande n&deg; 2546 du 10 avril dernier.

    Malheureusement, la date de livraison que vous nous proposez ne nous convient pas. Aussi, nous vous prions d''annuler cette commande.

    Salutations.


                                                                                     Arnaud MAB','2017-07-31','Y'),
 (3,'Comptabilit&eacute;','Commandes et livraisons','Annulation d''une commande dans les 7 jours','Objet : annulation d''une commande dans le d&eacute;lais de 7 jours (lettre avec accus&eacute; de r&eacute;ception).


Apostrophe,

Suite &agrave; la visite d''un de vos repr&eacute;sentants, je vous ai command&eacute;, le 9 juillet dernier, un aspirateur de marque MAB. La r&eacute;f&eacute;rence de cette commande porte le n&deg; 1234567.

Apr&egrave;s r&eacute;flexion et conform&eacute;ment &agrave; la l&eacute;gislation gabonaise pr&eacute;voyant un d&eacute;lai de r&eacute;tractation de 7 jours, je vous informe, par la pr&eacute;sente, de ma volont&eacute; d''annuler cette commande.

Je vous saurais gr&eacute; de me renvoyer le ch&egrave;que d''acompte vers&eacute; pour cet achat dans les meilleurs d&eacute;lais &agrave; l''adresse exp&eacute;diteur.

Formule de politesse.

         Arnaud MAB','2017-07-31','Y'),
 (4,'Comptabilit&eacute;','Commandes et livraisons','Appel d''offre pour livraison ponctuelle','Objet : appel d''offre pour service de livraison.


Apostrophe,

J''ai le plaisir de solliciter de vos services l''envoi d''un devis pour une prestation de service de livraison &agrave; caract&egrave;re exceptionnel.

Veuillez trouver ci-joint, le descriptif des marchandises &agrave; livrer comprenant les quantit&eacute;s, le volume, le poids ainsi que des pr&eacute;cisions concernant le caract&egrave;re fragile de certains produits.

Ces marchandises seront &agrave; retirer &agrave; l''entrep&ocirc;t de la soci&eacute;t&eacute; MAB, 241 route de Moulebidole sur la p&eacute;riode du 25/07 au 04/08 et &agrave; livrer &agrave; l''entreprise MAB Comptabilité &agrave; Mouila.

Je me tiens &agrave; votre disposition, aux coordonn&eacute;es jointes, pour toute pr&eacute;cision concernant cet appel d''offre.

Vous souhaitant bonne r&eacute;ception de ces documents et dans l''attente de votre r&eacute;ponse, je vous prie de croire, Apostrophe, en l''expression de ma sinc&egrave;re consid&eacute;ration.

                                                                             Arnaud MAB','2017-07-31','Y'),
 (5,'Comptabilit&eacute;','Commandes et livraisons','Appel d''offre pour livraison r&eacute;guli&egrave;re','Objet : appel d''offre pour service de livraison r&eacute;guli&egrave;re.

Apostrophe,

Je souhaiterais conna&icirc;tre vos tarifs pour un service de livraison hebdomadaire entre Kango et Ntoum portant sur la r&eacute;ception et l''acheminement de seize tonnes d''engrais conditionn&eacute;s en sacs de 200 kilos.

Le premier arrivage &eacute;tant pr&eacute;vu pour le 20 de ce mois, je vous serais reconnaissant de bien vouloir me faire parvenir un devis par email dans les meilleurs d&eacute;lais.

Pour toute pr&eacute;cision, contacter M. Arnaud MAB, service logistique, au num&eacute;ro indiqu&eacute;.

Formule de politesse.

                                                                                                                                                       Arnaud MAB','2017-07-31','Y'),
 (6,'Comptabilit&eacute;','Commandes et livraisons','Article &eacute;puis&eacute;','Objet: article &eacute;puis&eacute;.

Apostrophe,

Nous vous remercions pour la commande mentionn&eacute;e ci-dessus. Malheureusement, l''un des articles est &eacute;puis&eacute;. Il s''agit de l''article suivant :

- Article1245-9 : imprimante Superwriter 24.

Nous vous proposons, &agrave; la place :

- Article 2346-9 : imprimante Writingsup 24.

Ce produit poss&egrave;de les m&ecirc;mes caract&eacute;ristiques que l''imprimante que vous aviez choisie, mais co&ucirc;te 30 000 UM de plus. En compensation, nous sommes pr&ecirc;ts &agrave; joindre gratuitement une cartouche d''encre &agrave; votre livraison. 

Veuillez nous indiquer en signant au bas de cette lettre si vous commandez l''article 2346-9 ou si vous souhaitez annuler purement et simplement la commande. Dans ce cas, je vous retournerai un ch&egrave;que d''un montant correspondant au prix de l''article &eacute;puis&eacute;.

Avec toutes nos excuses, nous vous prions d''agr&eacute;er, Apostrophe, l''expression de nos sinc&egrave;res salutations.

Arnaud MAB

-----------------------------------------------------------------------------------------------------------------------------------------------


Apostrophe,


O  Je souhaite commander l''article de remplacement que vous m''avez propos&eacute;.
 
O  J''annule ma commande 

(Signature)','2017-07-31','Y'),
 (7,'Commerciaux','Clientèle','Absence de livraison sur commande &eacute;lectronique','Objet&nbsp;: absence de livraison sur commande &eacute;lectronique.

Apostrophe,

En date du ..., j''ai pass&eacute; commande d''un bureau sur votre site Internet. Cette commande a &eacute;t&eacute; enregistr&eacute;e sous le num&eacute;ro ... et le paiement effectu&eacute; par carte bancaire pour un montant de ... Fcfa. Votre confirmation de commande proposait un d&eacute;lai de livraison de ... jours.
Ce d&eacute;lai s''est &agrave; pr&eacute;sent &eacute;coul&eacute; et je n''ai re&ccedil;u aucune nouvelle de votre part. En outre, mes diff&eacute;rents emails sont rest&eacute;s sans r&eacute;ponse. A ce jour, le bureau n''a pas &eacute;t&eacute; livr&eacute; mais le montant du paiement a &eacute;t&eacute; d&eacute;bit&eacute; sur mon compte le ... .
Aussi par la pr&eacute;sente, je vous mets en demeure de me rembourser le montant de cet achat non livr&eacute;. A d&eacute;faut d''une r&eacute;ponse dans les 48&nbsp;heures, je me verrais dans l''obligation de transf&eacute;rer ce dossier &agrave; la DGC....

Comptant sur votre diligence, je vous prie de croire, Apostrophe, &agrave; mes salutations respectueuses.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (8,'Banque','Chèques','Certificat de non paiement','Objet : demande de certificat de non paiement.

Apostrophe,

Suite &agrave; un incident de paiement de la part d''un de mes clients, l''entreprise Soudard, et apr&egrave;s diverses d&eacute;marches infructueuses pour r&eacute;gler ce diff&eacute;rent de fa&ccedil;on amiable, j''ai d&eacute;cid&eacute; d''entamer des poursuites &agrave; son encontre.

Afin de proc&eacute;der, je vous saurais gr&eacute; de bien vouloir me transmettre, dans les meilleurs d&eacute;lais, un certificat de non paiement concernant le ch&egrave;que sans provision &eacute;mis par cette soci&eacute;t&eacute;, que je vous avais pr&eacute;sent&eacute; pour encaissement.

Dans l''attente, veuillez agr&eacute;er, Apostrophe, l''expression de mes salutations distingu&eacute;es.

Arnaud MAB','2017-08-01','Y'),
 (9,'Banque','Chèques','Ch&egrave;que non cr&eacute;dit&eacute;','Objet : Ch&egrave;que non cr&eacute;dit&eacute;.

Apostrophe,

Le ..., je vous ai remis un ch&egrave;que de la banque ... &eacute;mis par .... Je joins d''ailleurs &agrave; cette lettre la photocopie de la remise.

Or je m''&eacute;tonne qu''&agrave; ce jour ce ch&egrave;que n''ait pas &eacute;t&eacute; cr&eacute;dit&eacute; sur mon compte. J''esp&egrave;re qu''il ne s''agit l&agrave; que d''un incident technique et que vous voudrez bien y rem&eacute;dier dans les plus brefs d&eacute;lais.

Formule de politesse.

Arnaud MAB','2017-08-01','Y'),
 (10,'Banque','Chèques','Ch&egrave;que sans provision','Objet : ch&egrave;que sans provision.

Apostrophe,

Nous avons bien re&ccedil;u votre courrier du 5 ao&ucirc;t nous informant que le ch&egrave;que n&deg; 45456789 d''un montant 1.143 euros, que nous avons &eacute;mis en r&egrave;glement d''une facture &agrave; la soci&eacute;t&eacute; Soci&eacute;t&eacute;, ne peut &ecirc;tre pay&eacute; faute de provision.

Nous en sommes tr&egrave;s surpris car notre filiale camerounaise a effectu&eacute; un virement de 3.048 euros sur notre compte le 3 ao&ucirc;t. Je vous saurais gr&eacute; de v&eacute;rifier que ce virement a bien &eacute;t&eacute; enregistr&eacute; et de r&eacute;gler la soci&eacute;t&eacute; Soci&eacute;t&eacute; dans les plus brefs d&eacute;lais.

Avec nos remerciements.

Arnaud MAB','2017-08-01','Y'),
 (11,'Banque','Chèques','Ch&egrave;que sans provision - annulation de la p&eacute;nalit&eacute;','Objet : ch&egrave;que sans provision - annulation de la p&eacute;nalit&eacute;.

Apostrophe,

Client de votre banque depuis quelques mois, j''ai effectu&eacute; un ch&egrave;que sans provision d''une valeur de 190 000 Fcfa. Vous m''informez par courrier que vous pr&eacute;l&egrave;verez sur mon compte la somme de 42 000 Fcfa de p&eacute;nalit&eacute; lib&eacute;ratoire. Il s''agit de mon premier incident de paiement depuis un an.

Or depuis [le 1er janvier 2017], la loi certifie que la p&eacute;nalit&eacute; est annul&eacute;e si le client r&eacute;gularise sa situation dans [les deux mois], et s''il s''agit de son premier incident de paiement depuis un an.

Je vous remercie donc de bien vouloir appliquer strictement la loi et, ma situation &eacute;tant r&eacute;gularis&eacute;e, d''annuler ma p&eacute;nalit&eacute;.

Je vous prie d''agr&eacute;er, Apostrophe, l''assurance de ma sinc&egrave;re consid&eacute;ration.

Arnaud MAB','2017-08-01','Y'),
 (12,'Banque','Chèques','Ch&egrave;que sans provision - information du client','Objet : ch&egrave;que sans provision - information du client.

Apostrophe,

Client de votre banque depuis quelques mois, j''ai effectu&eacute; un ch&egrave;que sans provision d''une valeur de 45 euros. Je constate aujourd''hui en &eacute;tudiant mon relev&eacute; de compte que vous avez retenu sur mon compte la somme de 40 euros de frais bancaires.

Or depuis le [1er janvier 2010], la loi impose aux banques d''informer par tout moyen appropri&eacute; le titulaire du compte des cons&eacute;quences du d&eacute;faut de provision, avant de rejeter un ch&egrave;que. Or, je n''ai &agrave; ce jour jamais &eacute;t&eacute; inform&eacute;, ni par courrier, ni par t&eacute;l&eacute;phone, de l''absence de provision pour ce ch&egrave;que.

Je vous remercie donc de bien vouloir appliquer strictement la loi et, en compensation du pr&eacute;judice subi, d''annuler ma p&eacute;nalit&eacute;.

Je vous prie d''agr&eacute;er, Apostrophe, l''assurance de ma sinc&egrave;re consid&eacute;ration.

Arnaud MAB','2017-08-01','Y'),
 (13,'Banque','Chèques','Ch&eacute;quier','Objet : ch&eacute;quier.

Apostrophe,

J''ai manqu&eacute; plusieurs fois de ch&egrave;ques parce que vous ne me fournissez pas assez vite les ch&eacute;quiers renouvel&eacute;s automatiquement. Depuis le d&eacute;but de l''ann&eacute;e, cela s''est produit deux fois. Il est vrai que je fais beaucoup de ch&egrave;ques, &eacute;tant donn&eacute; que je ne veux pas avoir de carte de cr&eacute;dit.

Je pense que la solution est que vous me fournissiez au prochain renouvellement non pas un mais deux ch&eacute;quiers, et que vous me renouveliez le premier quand il sera fini aux trois quarts. Ainsi j''aurai toujours un ch&eacute;quier d''avance.

En esp&eacute;rant que vous r&eacute;pondrez favorablement &agrave; ma demande, je vous prie de croire, Apostrophe, &agrave; l''expression de mes sentiments distingu&eacute;s.

Pr&eacute;nom NOMS Bantou','2017-08-01','Y'),
 (14,'Banque','Chèques','Commande nouveau ch&eacute;quier','Objet : commande de ch&eacute;quier.

Apostrophe,

Client dans votre &eacute;tablissement depuis environ deux mois, je vous informe que j''arrive au terme de mon premier ch&eacute;quier.

N''ayant pas pens&eacute; &agrave; me renseigner sur vos modalit&eacute;s de renouvellement de ce type de titre de paiement, je vous informe par la pr&eacute;sente de ma volont&eacute; de disposer rapidement d''un second ch&eacute;quier et vous serais reconnaissant de faire le n&eacute;cessaire pour qu''il soit &agrave; ma disposition &agrave; vos bureaux avant l''&eacute;puisement du pr&eacute;c&eacute;dent.

Merci d''accuser r&eacute;ception de cette demande et de m''informer sur votre organisation en la mati&egrave;re, afin que je prenne l''habitude de vous pr&eacute;venir &agrave; chaque fois si besoin est.

Vous remerciant par avance et dans l''attente de votre r&eacute;ponse, je vous prie d''agr&eacute;er, Apostrophe, l''expression de mes sinc&egrave;res salutations.

Encore MOI','2017-08-01','Y'),
 (15,'Banque','Chèques','Confirmation du paiement d''un ch&egrave;que','Objet : confirmation du paiement d''un ch&egrave;que.

Apostrophe,

Par votre lettre du ../../.., vous m''avez demand&eacute; de vous confirmer l''autorisation de paiement du ch&egrave;que 
n&deg; 987654321 d''un montant de 950 000 UM que j''ai libell&eacute; &agrave; l''ordre de Mme ...

Par la pr&eacute;sente, je vous prie de bien vouloir proc&eacute;der &agrave; son paiement et vous remercie de votre vigilance.

Veuillez croire, Apostrophe, &agrave; l''expression de mes sentiments les meilleurs.

Encore MOI bis','2017-08-01','Y'),
 (16,'Banque','Chèques','Demande de blocage de provision','Objet : demande de blocage de provision.

Apostrophe,

Je, soussign&eacute;, MOI Toujours, titulaire dans votre &eacute;tablissement du compte n&deg; 999999000, vous saurais gr&eacute; de bien vouloir proc&eacute;der, par d&eacute;bit de ce compte, au blocage de la provision du ch&egrave;que n&deg; 5678 d''un montant de 2469,24 euros.

Formule de politesse.

Fait &agrave; Yaound&eacute;, le Date.

Toujours MOI','2017-08-01','Y'),
 (17,'Banque','Chèques','Demande de traveller''s cheques','Objet : demande de traveller''s ch&egrave;ques.

Apostrophe,

Je dois assister au Salon de l''automobile qui se d&eacute;roulera du 10 au 17 janvier &agrave; Denver, aux &Eacute;tats-Unis.

En vue de ce d&eacute;placement, je vous remercie de bien vouloir mettre &agrave; ma disposition, &agrave; compter du 7 janvier, l''&eacute;quivalent de 310 euros en traveller''s cheques libell&eacute;s en dollars. Vous voudrez bien trouver ci-joint la photocopie de mon passeport.

Avec mes remerciements,

Arnaud MOI','2017-08-01','Y'),
 (18,'Banque','Chèques','Demande d''un ch&egrave;que de banque','Objet : Demande d''un ch&egrave;que de banque.

Apostrophe,

Je vous avais parl&eacute; de mon projet d''acheter un box. Aujourd''hui, cette op&eacute;ration est sur le point de se r&eacute;aliser.

Aussi je vous remercie de bien vouloir &eacute;tablir un ch&egrave;que de banque d''un montant de ..., que vous pourrez d&eacute;biter de mon compte qui porte le num&eacute;ro ....

Je vous en remercie d''avance.

Formule de politesse.


Myself MOI','2017-08-01','Y'),
 (19,'Banque','Chèques','Demande information &eacute;mission ch&egrave;que en dollars','Objet : demande d''informations sur paiement par ch&egrave;que en dollars.

Apostrophe,

Souhaitant faire l''acquisition d''un produit que je ne trouve que sur un site internet de vente par correspondance am&eacute;ricain et ne souhaitant pas utiliser ma carte bancaire pour en faire l''acquisition, je vous &eacute;cris pour me renseigner sur votre politique concernant l''&eacute;mission de ch&egrave;ques en dollars.

M''est-il possible d''utiliser mon ch&eacute;quier habituel pour &eacute;tablir un ch&egrave;que en dollars au nom de cette soci&eacute;t&eacute; ou dois-je me procurer un titre de paiement sp&eacute;cial ? Si la r&eacute;ponse est positive, quelle est le co&ucirc;t de cette op&eacute;ration et comment g&eacute;rez-vous la conversion dollar-euro ?

Au cas o&ugrave; ce choix ne serait pas le plus judicieux, je vous serais reconnaissant de bien vouloir me conseiller sur la solution qui vous para&icirc;t la plus adapt&eacute;e pour mener &agrave; bien ce type de transaction.

Dans l''attente, veuillez agr&eacute;er, Apostrophe, l''expression de mes respectueuses salutations.

Pr&eacute;nom NOMS Bantou','2017-08-01','Y'),
 (20,'Banque','Chèques','Demande information r&eacute;ception ch&egrave;que en dollars','Objet : demande d''information sur d&eacute;p&ocirc;t de ch&egrave;que en dollars.

Apostrophe,

Je viens, par obligation, de recevoir un ch&egrave;que en dollars pour le paiement d''une prestation de conseil.

Face &agrave; cette situation pour la premi&egrave;re fois, je vous &eacute;cris, tout d''abord pour savoir si je peux d&eacute;poser ce ch&egrave;que sur mon compte professionnel sans contrainte particuli&egrave;re, et, si c''est le cas, pour me renseigner sur les conditions de traitement de ce genre d''op&eacute;ration par votre &eacute;tablissement.

Dans l''attente, veuillez agr&eacute;er, Apostrophe, l''expression de mes salutations distingu&eacute;es.

Arnaud MAB','2017-08-01','Y'),
 (21,'Banque','Chèques','Emetteur d''un ch&egrave;que sans provision','Objet : &eacute;metteur d''un ch&egrave;que sans provision.

Apostrophe,

Je porte &agrave; votre attention que le ch&egrave;que num&eacute;ro ... dat&eacute; du ... et du montant de ... euros que vous m''avez remis en r&egrave;glement du v&eacute;lo que je vous ai vendu a &eacute;t&eacute; rejet&eacute;, faute de provision sur votre compte.

Je vous somme d''honorer cette dette en approvisionnant votre compte afin qu''il soit possible de proc&eacute;der &agrave; une seconde pr&eacute;sentation. Si vous ne r&eacute;gularisez pas cette situation dans un d&eacute;lai de 30 jours, mon banquier me remettra un certificat de non-paiement. Je vous rappelle que la signification par huissier de justice de ce document peut donner lieu &agrave; une proc&eacute;dure de recouvrement forc&eacute;.

Veuillez croire, Apostrophe, &agrave; l''expression de mes sentiments les meilleurs.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (22,'Banque','Chèques','D&eacute;sistement d''un ch&egrave;que perdu','Objet : d&eacute;sistement d''un ch&egrave;que perdu ou vol&eacute;.

Je, soussign&eacute;, NOMS Pr&eacute;nom, r&eacute;sidant au Rue, CP Ville, b&eacute;n&eacute;ficiaire du ch&egrave;que n&deg; 87654, d''un montant de 832,78 euros &eacute;mis par la soci&eacute;t&eacute; Design Multimedia le 23/02/2017, ledit ch&egrave;que ayant &eacute;t&eacute; perdu et frapp&eacute; d''opposition, d&eacute;clare me d&eacute;sister purement et simplement de tous mes droits sur la provision de ce ch&egrave;que et renoncer &agrave; tout recours contre votre &eacute;tablissement au sujet de cette provision.

Je m''engage &agrave; vous remettre ce ch&egrave;que au cas o&ugrave; il serait retrouv&eacute; en y portant la mention &quot;Frapp&eacute; d''opposition&quot;.

Fait &agrave; Ville, le Date.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (23,'Banque','Chèques','Erreur d''imputation de ch&egrave;que','Objet : erreur d''imputation d''un ch&egrave;que.

Apostrophe,

Je viens de constater, en consultant mon relev&eacute; de comptes mensuel, une erreur d''imputation de ch&egrave;que en ma d&eacute;faveur.

Vous avez, en effet, d&eacute;bit&eacute; mon compte d''un montant de 432,15 euros en faveur de l''entreprise Mar&eacute;chal SA suite &agrave; l''&eacute;mission du ch&egrave;que n&deg; 13987. N''ayant jamais eu affaire &agrave; l''entreprise Mar&eacute;chal SA, et mon ch&eacute;quier actuel ne comportant que des num&eacute;ros allant jusqu''&agrave; 6600, il ne peut s''agir que d''une erreur de vos services. Je vous joins pour preuve, une copie du relev&eacute; en question.

Je vous saurais gr&eacute; de bien vouloir identifier l''&eacute;metteur de ce ch&egrave;que et de r&eacute;tablir l''&eacute;quilibre de nos comptes dans les plus brefs d&eacute;lais. Je vous prie &eacute;galement de r&eacute;gulariser le d&eacute;compte des op&eacute;rations effectu&eacute;es afin que les agios correspondants ne me soient pas factur&eacute;s.

Formule de politesse.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (24,'Banque','Chèques','Erreur sur le montant d''un ch&egrave;que mis en paiement','Objet : Erreur sur le montant d''un ch&egrave;que &agrave; cr&eacute;diter.

Apostrophe,

Le ..., j''ai remis &agrave; votre agence un ch&egrave;que de la banque ... &eacute;mis par .... Je joins &agrave; cette lettre la copie de la remise.

Comme vous pouvez le constater sur la photocopie, le ch&egrave;que portait un montant de .... Or, j''ai &eacute;t&eacute; cr&eacute;dit&eacute; pour ce ch&egrave;que d''un montant de ....

J''esp&egrave;re que vous voudrez bien rem&eacute;dier &agrave; cette erreur dans les plus brefs d&eacute;lais.

Formule de politesse.


Pr&eacute;nom NOMS','2017-08-01','Y'),
 (25,'Banque','Chèques','Opposition &agrave; ch&egrave;que','Objet : opposition &agrave; un ch&egrave;que.

Apostrophe,

Je, soussign&eacute;, Nom Pr&eacute;nom, titulaire chez vous du compte n&deg; 16546921000, d&eacute;clare faire opposition au paiement du ch&egrave;que n&deg; 8652, d''un montant de 1499, 90 euros, &eacute;mis le 12/11/2002 au profit de l''entreprise FAUXNOMS en raison d''une transaction commerciale frauduleuse au sujet de laquelle une plainte a &eacute;t&eacute; d&eacute;pos&eacute;e.

Veuillez donner suite &agrave; cette proc&eacute;dure et transmettre cette opposition aux services de la Banque de France en vue de son inscription au Fichier National des Ch&egrave;ques Irr&eacute;guliers.

J''ai bien &eacute;t&eacute; inform&eacute; que toute opposition injustifi&eacute;e au paiement d''un ch&egrave;que m''exposait &agrave; des poursuites, conform&eacute;ment &agrave; l''article 66 du d&eacute;cret-loi du 30 octobre 1935.

Formule de politesse.

Fait &agrave; Ville, le Date.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (26,'Banque','Chèques','Opposition suite &agrave; un ch&eacute;quier vol&eacute;','Objet : opposition suite &agrave; un ch&eacute;quier vol&eacute;.
Pi&egrave;ce jointe : 1 photocopie de la d&eacute;claration de vol.

Apostrophe,

Je viens par la pr&eacute;sente vous confirmer l&rsquo;opposition que j&rsquo;avais formul&eacute;e par t&eacute;l&eacute;phone au fichier central des ch&eacute;quiers et cartes vol&eacute;s ou perdus, suite au vol de mon ch&eacute;quier comportant les formules allant du num&eacute;ro &hellip; au num&eacute;ro &hellip;..

Vous trouverez ci-joint la photocopie de la d&eacute;claration de vol, effectu&eacute;e au commissariat de mon domicile. 

Je vous prie de croire, Apostrophe, en l&rsquo;expression de ma consid&eacute;ration distingu&eacute;e.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (27,'Banque','Chèques','R&egrave;glement ch&egrave;que sans provision &agrave; son b&eacute;n&eacute;ficiaire','Objet : r&egrave;glement d''un ch&egrave;que sans provision directement &agrave; son b&eacute;n&eacute;ficiaire.

Apostrophe,

Je vous prie de trouver ci-joint un courrier adress&eacute; au b&eacute;n&eacute;ficiaire d''un ch&egrave;que que j''ai malencontreusement &eacute;mis sans provision et que je viens de d&eacute;dommager en esp&egrave;ces.

Cette personne, n''ayant pu me rendre sur le champ le ch&egrave;que incrimin&eacute;, je lui ai demand&eacute; de me le restituer dans les meilleurs d&eacute;lais afin que je puisse vous le transmettre et ainsi, suspendre la proc&eacute;dure d''interdit bancaire dont je fais l''objet depuis la pr&eacute;sentation de ce ch&egrave;que &agrave; vos services.

Ma d&eacute;marche rapide aupr&egrave;s de ce d&eacute;biteur et ce courrier attestant de ma bonne volont&eacute;, je suis s&ucirc;r que vous ferez votre possible pour m''accorder le d&eacute;lai n&eacute;cessaire au r&egrave;glement de ce probl&egrave;me, dont l''issue ne d&eacute;pend plus seulement de moi.

Dans l''attente, je vous prie d''agr&eacute;er, Apostrophe, l''expression de mes respectueuses salutations.

Arnaud MAB','2017-08-01','Y'),
 (28,'Banque','Chèques','R&egrave;glement ch&egrave;que sans provision avec p&eacute;nalit&eacute;','Objet : r&eacute;gularisation d''un ch&egrave;que sans provision avec paiement de p&eacute;nalit&eacute; lib&eacute;ratoire.

Apostrophe,

Suite &agrave; l''&eacute;mission d''un ch&egrave;que sans provision, vous m''avez envoy&eacute; un courrier me demandant de ne plus utiliser de ch&egrave;que et de vous restituer les moyens de paiement en ma possession. Vous m''avez &eacute;galement inform&eacute; de la proc&eacute;dure d''interdit bancaire ouverte &agrave; mon encontre et des modalit&eacute;s de sa r&eacute;gularisation.

Je vous informe qu''apr&egrave;s approvisionnement de mon compte bancaire, le ch&egrave;que n&deg; 16546 incrimin&eacute; a &eacute;t&eacute; repr&eacute;sent&eacute; au paiement et honor&eacute; le 12/11/2002. De plus, je vous prie de trouver ci-joint les timbres fiscaux correspondants au paiement de la p&eacute;nalit&eacute; lib&eacute;ratoire destin&eacute;e &agrave; la lev&eacute;e de la proc&eacute;dure d''interdit bancaire en cours.

Vous souhaitant bonne r&eacute;ception de ces documents et dans l''espoir d''un traitement rapide de ma situation pour un retour &agrave; la normale, je vous prie d''agr&eacute;er, Apostrophe, l''expression de ma sinc&egrave;re consid&eacute;ration.

Pr&eacute;nom MOI','2017-08-01','Y'),
 (29,'Banque','Chèques','R&eacute;gularisation apr&egrave;s ch&egrave;ques sans provision','Objet : r&eacute;gularisation apr&egrave;s ch&egrave;ques sans provision.

Apostrophe,

Suite aux trois ch&egrave;ques sans provision qui ont &eacute;t&eacute; rejet&eacute;s, je vous fais savoir que j''ai r&eacute;gularis&eacute; ma situation aupr&egrave;s des trois b&eacute;n&eacute;ficiaires des ch&egrave;ques. Je vous joins pour deux d''entre eux les ch&egrave;ques qu''ils m''ont rendus apr&egrave;s que je les ai pay&eacute;s en esp&egrave;ces ; quant au troisi&egrave;me cr&eacute;ancier, mon compte ayant &eacute;t&eacute; r&eacute;approvisionn&eacute; entre-temps, il a pr&eacute;f&eacute;r&eacute; repr&eacute;senter &agrave; nouveau le ch&egrave;que.

Je vous ai remis tous les ch&eacute;quiers et cartes de cr&eacute;dit en ma possession, d&egrave;s que vous me l''avez demand&eacute;.

Ces incidents de paiement ayant &eacute;t&eacute; r&eacute;solus dans le d&eacute;lai de trente jours impartis par la loi, je vous demanderais de bien vouloir m''indiquer dans combien de temps l''interdiction bancaire temporaire pourra &ecirc;tre lev&eacute;e, et vers quelle date je pourrai &agrave; nouveau me servir de ma carte bleue et de mon ch&eacute;quier.

Comptant sur votre diligence pour faire lever le plus rapidement possible mon interdiction bancaire par la Banque du Gabon, je vous prie de croire, Apostrophe, &agrave; l''expression de mes sentiments distingu&eacute;s.

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (30,'Banque','Chèques','Traveller''s cheques','Objet : traveller''s ch&egrave;ques.

Apostrophe,

Je dois assister au Salon de l''agriculture qui se d&eacute;roulera du 10 au 19 janvier &agrave; Chicago.

En vue de ce d&eacute;placement, veuillez mettre &agrave; ma disposition &agrave; compter du 7 janvier l''&eacute;quivalent de 
800 dollars en traveller''s ch&egrave;ques. Vous voudrez bien trouver ci-joint la photocopie de mon passeport.

Avec mes remerciements,

Pr&eacute;nom NOMS','2017-08-01','Y'),
 (31,'Banque','Découverts','Augmentation du d&eacute;couvert autoris&eacute;','Objet : augmentation du d&eacute;couvert autoris&eacute;.

Apostrophe,

Comme vous pouvez le constater sur mon bulletin de salaire de janvier 2002, ma r&eacute;mun&eacute;ration mensuelle est pass&eacute;e de 1 200 000 &agrave; 1 500 000 UM.

Je souhaiterais en cons&eacute;quence que vous m''accordiez un d&eacute;couvert sur mon compte courant de 900 000 UM, au lieu de 600 000 UM actuellement.

Je vous remercie par avance de bien vouloir acc&eacute;der &agrave; ma demande.

Veuillez agr&eacute;er, Apostrophe, l''expression de mes meilleurs sentiments.

C''est MOI','2017-08-01','Y'),
 (32,'Banque','Découverts','Autorisation de d&eacute;passement de d&eacute;couvert','Objet : autorisation de d&eacute;passement de d&eacute;couvert.

Apostrophe,

Je compte entreprendre des travaux &agrave; mon domicile &agrave; partir du d&eacute;but du mois de f&eacute;vrier. Au cours de cette p&eacute;riode, des factures assez importantes vont m''&ecirc;tre adress&eacute;es par les entreprises et j''effectuerai les ordres de virement correspondants. 

Je souhaite vous pr&eacute;venir &agrave; l''avance, car cela pourrait entra&icirc;ner un d&eacute;passement momentan&eacute; du d&eacute;couvert autoris&eacute; que vous m''avez accord&eacute; sur mon compte courant. J''ai calcul&eacute; avec pr&eacute;cision mon budget pour ces travaux et n''aurai aucune peine &agrave; les financer. Je dois seulement &eacute;taler sur quelques mois le paiement de ces d&eacute;penses, les acomptes &agrave; verser aux entreprises en d&eacute;but de travaux &eacute;tant souvent assez &eacute;lev&eacute;s.

Je vous remercie par avance de bien vouloir acc&eacute;der &agrave; ma demande et vous prie de croire, Apostrophe, &agrave; l''expression de mes sentiments les meilleurs.

C''est bien MOI','2017-08-02','Y'),
 (33,'Banque','Découverts','Demande d''annulation de proc&eacute;dure d''interdit bancaire','Objet : demande d''annulation de proc&eacute;dure d''interdit bancaire.

Apostrophe,

Je viens de recevoir avec surprise un courrier m''informant de l''ouverture d''une proc&eacute;dure d''interdit bancaire &agrave; mon encontre, suite &agrave; l''&eacute;mission d''un ch&egrave;que sans provision d''un montant de 40 000 Fcfa.

Client chez vous depuis plus de dix ans sans avoir jamais eu aucun probl&egrave;me s&eacute;rieux, je trouve scandaleux qu''un d&eacute;faut minime de provision sur mon compte donne lieu, primo, au non r&egrave;glement de ce ch&egrave;que par votre &eacute;tablissement et secundo, &agrave; la fermeture de mon dossier et sa transmission &agrave; la Banque de France.

Je trouve &eacute;galement intol&eacute;rable de votre part ne n''avoir pas pris contact avec moi pour m''informer de ce risque et me demander de r&eacute;gulariser cette situation avant d''en arriver &agrave; de telles extr&eacute;mit&eacute;s.

N''&eacute;tant ni un criminel, ni un mauvais payeur, je vous saurais gr&eacute; de bien vouloir faire le n&eacute;cessaire pour que cette proc&eacute;dure soit interrompue rapidement. En cas de refus de votre part, je me verrai dans l''obligation de me plaindre aupr&egrave;s de votre hi&eacute;rarchie et de prendre contact avec les associations de protection des consommateurs.

Formule de politesse.

Pr&eacute;nom NOMS','2017-08-02','Y'),
 (34,'Banque','Découverts','Demande d''augmentation de d&eacute;couvert','Objet : Demande d''augmentation de d&eacute;couvert.

Apostrophe,

Je suis client dans votre agence depuis d&eacute;j&agrave; quatre ans et, comme vous avez pu le constater, mes revenus ont sensiblement augment&eacute; entre-temps. De plus, je suis maintenant en CDI.

Vous avez pu vous rendre compte que je n''ai jamais abus&eacute; de mon droit au d&eacute;couvert. Cependant, je souhaiterais que vous augmentiez mon plafond de d&eacute;couvert de ..., ce qui correspondrait &agrave; ...% de mon nouveau revenu. Cela me permettrait de faire face plus facilement &agrave; toutes les d&eacute;penses impond&eacute;rables qu''on peut rencontrer dans la vie.

J''esp&egrave;re que vous donnerez une suite favorable &agrave; ma demande.

Formule de politesse.


Arnaud MAB','2017-08-02','Y'),
 (35,'Banque','Découverts','Demande d''augmentation de d&eacute;couvert','Objet : Demande d''augmentation d''autorisation de d&eacute;couvert.

Apostrophe,

Je suis client dans votre agence depuis d&eacute;j&agrave; quelques ann&eacute;es, et le compte de ma soci&eacute;t&eacute; est &eacute;galement enregistr&eacute; chez vous.

Vous avez pu remarquer que mon entreprise se porte bien. Nous &eacute;tendons nos activit&eacute;s et nous pr&eacute;voyons une augmentation du chiffre d''affaires de 30% pour cette ann&eacute;e.

Mais, de ce fait, nos besoins de liquidit&eacute;s vont augmenter, en particulier pour payer les fournisseurs.
Aussi, j''aimerais que vous portiez le plafond d''autorisation de d&eacute;couvert &agrave; ..., ce qui repr&eacute;sente une augmentation proportionnelle &agrave; celle de notre chiffre d''affaires.

J''esp&egrave;re que vous donnerez une suite favorable &agrave; ma demande.

Formule de politesse.


Pr&eacute;nom NOMS','2017-08-02','Y'),
 (36,'Banque','Découverts','Demande d''augmentation provisoire de d&eacute;couvert','Objet : Demande d''augmentation provisoire d''autorisation de d&eacute;couvert.

Apostrophe,

Je suis client dans votre agence depuis quelques ann&eacute;es, et vous avez pu remarquer que je n''ai quasiment jamais d&eacute;pass&eacute; le montant de mon d&eacute;couvert autoris&eacute;.

Cependant, cet &eacute;t&eacute;, ma femme et moi d&eacute;sirons r&eacute;nover notre appartement. Nous pouvons d''ores et d&eacute;j&agrave; r&eacute;gler la premi&egrave;re partie des travaux, mais il nous manque ... afin de mener &agrave; bien notre projet.

Aussi, plut&ocirc;t que de vendre une partie de nos placements, que vous avez en garde, je pr&eacute;f&eacute;rerais que vous ayez l''obligeance de bien vouloir porter mon autorisation de d&eacute;couvert &agrave; ..., pendant quelques mois, le temps que nous puissions rembourser les frais occasionn&eacute;s par la r&eacute;novation.

J''esp&egrave;re que vous donnerez une suite favorable &agrave; ma demande.

Formule de politesse.


Pr&eacute;nom NOMS','2017-08-02','Y'),
 (37,'Banque','Découverts','Demande de n&eacute;gociation d''agios','Objet : Demande de n&eacute;gociation d''agios.

Apostrophe,

Je suis client de votre agence depuis maintenant huit ans. Dans l''ensemble, je suis tr&egrave;s satisfait des diff&eacute;rents services que vous avez pu me proposer. D''ailleurs, j''ai souscrit &agrave; diff&eacute;rents placements financiers dans votre agence.

Toutefois, de par mes nouvelles activit&eacute;s, vous avez pu vous rendre compte que les montants de mes d&eacute;couverts, m&ecirc;me s''ils restent dans les limites du plafond d''autorisation convenu, ont beaucoup augment&eacute;.

Aussi les frais d''agios commencent &agrave; me revenir fort cher. De ce fait, j''aimerais que nous puissions envisager une r&eacute;duction du taux d''int&eacute;r&ecirc;t de mon d&eacute;couvert autoris&eacute;.

J''esp&egrave;re que nous r&eacute;ussirons &agrave; trouver un arrangement dans ce sens.

Formule de politesse.


Arnaud MAB','2017-08-02','Y'),
 (38,'Banque','Découverts','Plainte proc&eacute;dure d''interdit bancaire','Objet : plainte pour lancement de proc&eacute;dure d''interdit bancaire.

Apostrophe,

Je vous &eacute;cris pour me plaindre d''une proc&eacute;dure d''interdit bancaire ouverte &agrave; mon encontre par vos service.

Cette proc&eacute;dure a &eacute;t&eacute; initi&eacute;e suite &agrave; une utilisation frauduleuse de ma carte bancaire ayant entra&icirc;n&eacute; un d&eacute;couvert important sur mon compte et un refus de payer la derni&egrave;re s&eacute;rie de ch&egrave;ques que j''ai &eacute;mis.

Le contrat qui nous lie concernant l''utilisation de ma carte bancaire pr&eacute;voit une assurance destin&eacute;e &agrave; couvrir ce genre de risques et les faire prendre en charge par votre &eacute;tablissement.

Je vous saurais donc gr&eacute; de faire le n&eacute;cessaire pour que la somme qui m''a &eacute;t&eacute; d&eacute;rob&eacute;e soit couverte selon les modalit&eacute;s de ce contrat et que la proc&eacute;dure en cours soit annul&eacute;e au plus vite.

Formule de politesse.

Pr&eacute;nom NOMS','2017-08-02','Y'),
 (39,'Banque','Découverts','Plainte suite &agrave; rupture de cr&eacute;dit','Objet : r&eacute;clamation suite &agrave; rupture de cr&eacute;dit.

Apostrophe,

Nous avions convenu lors du rendez-vous que j''ai eu avec vous le 12 du mois dernier que mon compte pouvait fonctionner &agrave; d&eacute;couvert jusqu''&agrave; un d&eacute;bit de dix mille euros et ce, apr&egrave;s que vous ai apport&eacute; toutes les garanties demand&eacute;es.

Or, je constate que le paiement des trois derniers ch&egrave;ques que j''ai &eacute;mis n''a pas &eacute;t&eacute; honor&eacute; par votre &eacute;tablissement et ce, sans m''en avoir pr&eacute;alablement inform&eacute;. Je consid&egrave;re ce refus de paiement comme une rupture abusive de cr&eacute;dit.

Je vous prie donc, de bien vouloir m''envoyer un courrier pr&eacute;cisant que ce non paiement est d&ucirc; &agrave; une erreur de vos services afin que puisse continuer &agrave; travailler avec mes fournisseurs. Je vous prie &eacute;galement de bien vouloir annuler l''imputation de frais qui m''a &eacute;t&eacute; faite suite &agrave; ce refus et de contacter les services de la Banque de France afin de stopper une &eacute;ventuelle proc&eacute;dure engag&eacute;e &agrave; mon encontre.

En cas de refus, je me verrais dans l''obligation de m''adresser &agrave; l''Association Fran&ccedil;aise des Usagers des Services Bancaires et d''initier un recours contre votre &eacute;tablissement.

Formule de politesse.

Pr&eacute;nom NOMS','2017-08-02','Y'),
 (40,'Banque','Divers','Envoi de bilan','Objet : envoi de bilan.

Apostrophe,

Suite &agrave; notre entretien t&eacute;l&eacute;phonique, je vous prie de trouver ci-joint le bilan de notre soci&eacute;t&eacute; ainsi que les fiches de renseignements, que vous nous aviez fait parvenir, d&ucirc;ment remplies.

Je vous en souhaite bonne r&eacute;ception et vous prie d''agr&eacute;er, Apostrophe, l''expression de mes salutations distingu&eacute;es. 

Pr&eacute;nom NOMS','2017-08-02','Y'),
 (41,'Banque','Divers','Informations sur un client','Objet : informations sur un client.

Apostrophe,

Notre soci&eacute;t&eacute;, Soci&eacute;t&eacute;, est sur le point de conclure un contrat avec l''un de vos clients, l''h&ocirc;tel .... Le service achat de cet &eacute;tablissement souhaite nous passer une commande de linge de l''ordre de cinq mille cinq cent euros (5.500 euros) dont le r&egrave;glement s''effectuera en douze mensualit&eacute;s.

Je vous serais reconnaissant de bien vouloir me pr&eacute;ciser si vous honorerez ces mensualit&eacute;s qui s''&eacute;l&egrave;vent chacune &agrave; quatre cent cinquante sept euros (457 euros).

Dans l''attente de votre r&eacute;ponse, je vous prie de croire, Apostrophe, &agrave; l''expression de mes sentiments les meilleurs.

Pr&eacute;nom NOMS','2017-08-02','Y'),
 (42,'Banque','Divers','Renseignements cr&eacute;dit bail','Objet : demande d''information sur Cr&eacute;dit Bail.

Apostrophe,

Client chez vous en tant que g&eacute;rant de la soci&eacute;t&eacute; &quot;Inter France Net&quot;, je vous &eacute;cris pour me renseigner sur le Cr&eacute;dit Bail.

Devant le d&eacute;veloppement de mon activit&eacute;, j''envisage, en effet, de faire l''acquisition d''un v&eacute;hicule utilitaire pour le compte de la soci&eacute;t&eacute;. Un ami m''ayant parl&eacute; de cette possibilit&eacute;, j''aimerais savoir si vous proposez ce type de service et, si c''est le cas, en conna&icirc;tre les m&eacute;canismes et les avantages par rapport &agrave; la souscription d''un cr&eacute;dit traditionnel.

Mon activit&eacute; ne me permettant actuellement pas de me d&eacute;placer pour en discuter avec vous, je vous saurais gr&eacute; de bien vouloir m''envoyer toute documentation me permettant de mieux en &eacute;valuer la nature et l''opportunit&eacute; pour moi d''y avoir recours.

Dans l''attente, veuillez agr&eacute;er, Apostrophe, l''expression de mes respectueuses salutations.

Pr&eacute;nom NOMS','2017-08-02','Y'),
 (43,'Banque','Divers','Plainte qualit&eacute; de l''accueil','Objet : plainte concernant la qualit&eacute; de l''accueil.

Apostrophe,

Je viens d''&ecirc;tre re&ccedil;u par l''un de vos conseillers, M. NGUEMA MOUNDOUNGA, et je tiens &agrave; vous signaler l''accueil tr&egrave;s d&eacute;sagr&eacute;able que j''ai d&ucirc; subir.

Etant venu n&eacute;gocier un pr&ecirc;t immobilier qu''il a refus&eacute; de m''accorder, je me suis vu expliquer, avec un manque de courtoisie insupportable que ma situation ne me permettait pas de pr&eacute;tendre &agrave; un tel emprunt et qu''il &eacute;tait inutile, &agrave; l''avenir, de le d&eacute;ranger &agrave; nouveau si elle n''&eacute;voluait pas de fa&ccedil;on significative.

Comprenant parfaitement que vous ne puissiez acc&eacute;der &agrave; toutes les demandes, je trouve toutefois particuli&egrave;rement d&eacute;plac&eacute; de rabaisser ainsi vos clients compte tenu, notamment, des scandales financiers qui ont r&eacute;cemment &eacute;maill&eacute; l''actualit&eacute; et dans lesquels votre &eacute;tablissement s''est trouv&eacute; impliqu&eacute; &agrave; plusieurs reprises.

J''exige donc de recevoir une lettre d''excuses et d''obtenir un nouveau rendez-vous avec un autre conseiller afin que ma situation soit r&eacute;examin&eacute;e. Je vous informe qu''en cas de refus, je me r&eacute;soudrai &agrave; changer de banque.

Formule de politesse.

Pr&eacute;nom NOMS','2017-08-02','Y');
            ";
            return $forge->query($sql);
        } catch (\Throwable $e) {
            throw new \Exception("Erreur création table {$this->table}: " . $e->getMessage()."\n".$e);
        }
    }

    public function down()
    {
        $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
        $forge = new Forge($db);

        return $forge->dropTable($this->table);
    }
}