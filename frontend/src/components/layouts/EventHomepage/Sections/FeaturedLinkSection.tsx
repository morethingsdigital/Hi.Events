import {t} from "@lingui/macro";
import {IconExternalLink} from "@tabler/icons-react";
import {HomepageSection, Image} from "../../../../types.ts";
import {UserGeneratedContent} from "../../../common/UserGeneratedContent";
import {HomepageSectionClasses} from "../Lineup";
import {responsiveImage} from "../../../../utilites/imageTransform.ts";
import classes from "./Sections.module.scss";

const IMAGE_SIZES = '(max-width: 480px) 100vw, 320px';

export const FeaturedLinkSection = ({images, section, sectionClasses}: {
    images: Image[],
    section: HomepageSection,
    sectionClasses: HomepageSectionClasses,
}) => {
    const url = section.link_url;
    if (!url?.startsWith('https://')) {
        return null;
    }

    const imageId = section.image_ids?.[0];
    const image = images.find(candidate => Number(candidate.id) === imageId);

    return (
        <section className={`${sectionClasses.section} ${classes.queryContainer}`} id={`section-${section.id}`} data-testid="homepage-section-featured_link">
            <div className={classes.featuredLink} data-has-image={!!image || undefined}>
                {image && (
                    <div className={classes.featuredLinkImage} style={{backgroundColor: image.avg_colour ?? undefined}}>
                        <img {...responsiveImage(image.url, IMAGE_SIZES)} alt="" loading="lazy" decoding="async"/>
                    </div>
                )}
                <div className={classes.featuredLinkBody}>
                    {section.heading && <h2 className={classes.featuredLinkTitle}>{section.heading}</h2>}
                    {section.body && <UserGeneratedContent className={classes.featuredLinkText} html={section.body}/>}
                    <a href={url} target="_blank" rel="noopener noreferrer nofollow" className={classes.featuredLinkButton}>
                        {section.link_label || t`Get tickets`}
                        <IconExternalLink aria-hidden="true"/>
                    </a>
                </div>
            </div>
        </section>
    );
};
