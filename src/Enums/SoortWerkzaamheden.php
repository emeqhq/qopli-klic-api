<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Enums;

/**
 * Waarden van de IMKL-waardelijst SoortWerkzaamhedenValue (GIA-POST-API v0.89).
 */
enum SoortWerkzaamheden: string
{
    case AardingSlaan                       = 'aardingSlaan';
    case ArcheologischOnderzoek             = 'archeologischOnderzoek';
    case Baggerwerk                         = 'baggerwerk';
    case Bestratingswerk                    = 'bestratingswerk';
    case BodemonderzoekSonderingen          = 'bodemonderzoekSonderingen';
    case Bodemsanering                      = 'bodemsanering';
    case BomenRooienOfPlanten               = 'bomenRooienOfPlanten';
    case Bouwwerkzaamheden                  = 'bouwwerkzaamheden';
    case CAIkabelLeggen                     = 'CAIkabelLeggen';
    case DamwandBeschoeiingSlaan            = 'damwandBeschoeiingSlaan';
    case Diepploegen                        = 'diepploegen';
    case Drainage                           = 'drainage';
    case DuikersLeggen                      = 'duikersLeggen';
    case Funderingswerk                     = 'funderingswerk';
    case GasleidingLeggen                   = 'gasleidingLeggen';
    case GrondwerkBouwrijpMaken             = 'grondwerkBouwrijpMaken';
    case HandholesPlaatsen                  = 'handholesPlaatsen';
    case HDPEbuisLeggen                     = 'HDPEbuisLeggen';
    case Heien                              = 'heien';
    case HekwerkPlaatsen                    = 'hekwerkPlaatsen';
    case Hovenierswerkzaamheden             = 'hovenierswerkzaamheden';
    case HuisaansluitingenMaken             = 'huisaansluitingenMaken';
    case KabelsLeidingenLeggen              = 'kabelsLeidingenLeggen';
    case KabelsLeidingenVerleggen           = 'kabelsLeidingenVerleggen';
    case LeggenHoogspanning                 = 'leggenHoogspanning';
    case LeggenLaagspanning                 = 'leggenLaagspanning';
    case LeggenMiddenspanning               = 'leggenMiddenspanning';
    case MantelbuisLeggen                   = 'mantelbuisLeggen';
    case OVwerkzaamheden                    = 'OVwerkzaamheden';
    case PalenMastenPlaatsenVerwijderen     = 'palenMastenPlaatsenVerwijderen';
    case PersingBoring                      = 'persingBoring';
    case ProefsleuvenGraven                 = 'proefsleuvenGraven';
    case Reconstructiewerkzaamheden         = 'reconstructiewerkzaamheden';
    case Rioleringswerkzaamheden            = 'rioleringswerkzaamheden';
    case Ruilverkaveling                    = 'ruilverkaveling';
    case Sloopwerkzaamheden                 = 'sloopwerkzaamheden';
    case StadsverwarmingLeggen              = 'stadsverwarmingLeggen';
    case StobbenFrezen                      = 'stobbenFrezen';
    case TanksPuttenContainersInOfUitgraven = 'tanksPuttenContainersInOfUitgraven';
    case TelefoonkabelsLeggen               = 'telefoonkabelsLeggen';
    case TrafostationPlaatsen               = 'trafostationPlaatsen';
    case VerwijderenKabelsLeidingen         = 'verwijderenKabelsLeidingen';
    case VijverGraven                       = 'vijverGraven';
    case VoerkuilenGraven                   = 'voerkuilenGraven';
    case WaterbouwkundigeWerken             = 'waterbouwkundigeWerken';
    case WaterleidingLeggen                 = 'waterleidingLeggen';
    case Wegenbouw                          = 'wegenbouw';
    case WerkAanBestaandeLeiding            = 'werkAanBestaandeLeiding';
    case Woningbouw                         = 'woningbouw';
    case WoonrijpMaken                      = 'woonrijpMaken';
    case ZinkerMaken                        = 'zinkerMaken';
}
