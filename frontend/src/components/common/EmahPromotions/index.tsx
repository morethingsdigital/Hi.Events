import {t} from "@lingui/macro";
import {Button} from "@mantine/core";
import {IconBrandInstagram, IconExternalLink} from "@tabler/icons-react";
import {Card} from "../Card";
import classes from "./EmahPromotions.module.scss";

/**
 * EMAH: promotion boxes shown below the tickets (Instagram and equipment rental).
 */
export const EmahPromotions = () => {
    return (
        <div className={classes.promotions}>
            <Card className={classes.promotion}>
                <p>{t`Follow us on Instagram so you don't miss any news!`}</p>
                <Button
                    component="a"
                    href="https://instagram.com/emahevents"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="outline"
                    size="sm"
                    leftSection={<IconBrandInstagram size={18}/>}
                >
                    {t`@emahevents on Instagram`}
                </Button>
            </Card>

            <Card className={classes.promotion}>
                <p>{t`We also rent out event equipment! Whether it's a small birthday party or a big open-air festival: get in touch now!`}</p>
                <Button
                    component="a"
                    href="https://emahevents.de/verleih"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="outline"
                    size="sm"
                    leftSection={<IconExternalLink size={18}/>}
                >
                    {t`Learn more`}
                </Button>
            </Card>
        </div>
    );
};
