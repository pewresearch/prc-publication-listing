/**
 * WordPress Dependencies
 */
import { CheckboxControl } from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { useEffect } from '@wordpress/element';
import { useEntityProp } from '@wordpress/core-data';
import { registerPlugin } from '@wordpress/plugins';
import { PluginPostStatusInfo } from '@wordpress/editor';

function PRCPostVisibility() {
	const { editPost, removeEditorPanel } = useDispatch('core/editor');

	// The toggles below own visibility, so the core taxonomy panel is redundant.
	useEffect(() => {
		removeEditorPanel('taxonomy-panel-_post_visibility');
	}, [removeEditorPanel]);

	const { selectedPostVisibilityTerms, hiddenOnIndexTermId, postType } =
		useSelect((select) => {
			const _selectedPostVisibilityTermIds =
				select('core/editor').getEditedPostAttribute(
					'_post_visibility'
				) ?? [];
			const postVisibilityTerms = select('core').getEntityRecords(
				'taxonomy',
				'_post_visibility'
			);

			const hiddenOnIndexTerm = postVisibilityTerms?.find(
				(term) => term.slug === 'hidden-on-index'
			);

			return {
				selectedPostVisibilityTerms: _selectedPostVisibilityTermIds,
				hiddenOnIndexTermId: hiddenOnIndexTerm?.id,
				postType: select('core/editor').getCurrentPostType(),
			};
		}, []);

	const isHiddenOnIndex =
		hiddenOnIndexTermId !== null &&
		hiddenOnIndexTermId !== undefined &&
		(selectedPostVisibilityTerms ?? []).includes(hiddenOnIndexTermId);

	const [seoData, setSeoData] = useEntityProp(
		'postType',
		postType,
		'prc_seo_data'
	);
	// Check if seoData has data... and if so set const hasSEOData to true...
	const hasSEOData = seoData && Object.keys(seoData).length > 0;

	const handleVisibilityToggle = (termId, isChecked) => {
		if (termId === null || termId === undefined) return;
		let newTerms = [...(selectedPostVisibilityTerms || [])];

		if (isChecked) {
			if (!newTerms.includes(termId)) {
				newTerms.push(termId);
			}
		} else {
			newTerms = newTerms.filter((id) => id !== termId);
		}

		editPost({ _post_visibility: newTerms });
	};

	return (
		<>
			<PluginPostStatusInfo>
				<CheckboxControl
					label="Hide on publications archive"
					help="Excludes this post from /publications and other publication listings."
					checked={isHiddenOnIndex}
					onChange={(checked) =>
						handleVisibilityToggle(hiddenOnIndexTermId, checked)
					}
					__nextHasNoMarginBottom
				/>
			</PluginPostStatusInfo>
			{hasSEOData && (
				<PluginPostStatusInfo>
					<CheckboxControl
						label="Hide from search engines"
						help="Asks search engines like Google not to index this post."
						checked={seoData?.noindex || false}
						onChange={(checked) =>
							setSeoData({
								...(seoData || {}),
								noindex: checked,
							})
						}
						__nextHasNoMarginBottom
					/>
				</PluginPostStatusInfo>
			)}
		</>
	);
}

registerPlugin('prc-post-visibility', { render: PRCPostVisibility });
